<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Mail\AppointmentAiBriefReadyMail;
use App\Models\Appointment;
use App\Models\AppointmentAiBrief;
use App\Services\AppointmentBrief\AiBriefGenerator;
use App\Services\AppointmentBrief\BriefEligibility;
use App\Services\AppointmentBrief\BriefSettings;
use App\Services\AppointmentBrief\BriefText;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Prepara la orientación IA para el médico de una cita confirmada. Corre en cola, aparte de todo lo demás:
 * si OpenAI tarda o falla, la reserva, el pago y Zoom no se enteran. Es idempotente.
 */
class GenerateAppointmentAiBrief implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $timeout = 90;

    /** @param bool $notify avisar al médico por correo cuando termine (false si lo pidió él mismo al abrir la cita) */
    public function __construct(public int $appointmentId, public bool $notify = true)
    {
    }

    public function backoff(): array
    {
        return [45];
    }

    public function handle(): void
    {
        $lock = Cache::lock('ai-brief:' . $this->appointmentId, 150);
        if (!$lock->get()) {
            return; // ya hay otro proceso con esta cita
        }

        try {
            $this->run();
        } finally {
            $lock->release();
        }
    }

    private function run(): void
    {
        $appointment = Appointment::with(['patient', 'doctor.user'])->find($this->appointmentId);

        if (!$appointment || !BriefEligibility::passes($appointment)) {
            return;
        }

        $brief = AppointmentAiBrief::firstOrCreate(['appointment_id' => $appointment->id], ['status' => 'pending']);

        if (in_array($brief->status, ['done', 'skipped'], true)) {
            return;
        }

        if ($brief->status === 'failed') {
            $brief->update(['status' => 'pending', 'error' => null]);
        }

        $age = $appointment->patient?->age;
        $age = is_numeric($age) ? (int) $age : null;
        $sex = $appointment->patient?->gender;

        $result = app(AiBriefGenerator::class)->generate(
            BriefText::cleanMotive($appointment->notes),
            $age,
            is_string($sex) ? $sex : null,
        );
        $data = $result['data'];

        $meta = [
            'model'        => $result['model'],
            'tokens_in'    => $result['tokens_in'],
            'tokens_out'   => $result['tokens_out'],
            'generated_at' => now(),
            'error'        => null,
        ];

        if (!$data['es_medico']) {
            $brief->update($meta + ['status' => 'skipped', 'content' => null]);

            return;
        }

        $brief->update($meta + ['status' => 'done', 'content' => $data]);

        if ($this->notify) {
            $this->notifyDoctor($appointment, $data);
        }
    }

    private function notifyDoctor(Appointment $appointment, array $data): void
    {
        try {
            $email = $appointment->doctor?->user?->email;
            if (!$email) {
                return;
            }

            // El área solo viaja por correo si el administrador lo activó, la IA la determinó y el tema no es sensible.
            $area = null;
            if (BriefSettings::emailArea() && !$data['tema_sensible'] && $data['area'] !== BriefText::NO_AREA) {
                $area = $data['area'];
            }

            Mail::to($email)->send(new AppointmentAiBriefReadyMail($appointment, $area));
        } catch (Throwable $e) {
            Log::warning('ai_brief.mail_failed', ['appointment_id' => $appointment->id, 'error' => class_basename($e)]);
        }
    }

    /** Agotados los intentos: se marca como fallida (sin texto del paciente en el error). */
    public function failed(Throwable $e): void
    {
        try {
            AppointmentAiBrief::where('appointment_id', $this->appointmentId)
                ->whereNotIn('status', ['done', 'skipped'])
                ->update(['status' => 'failed', 'error' => mb_substr(class_basename($e) . ': ' . $e->getMessage(), 0, 240)]);
        } catch (Throwable) {
            // nada más que hacer
        }

        Log::warning('ai_brief.failed', ['appointment_id' => $this->appointmentId, 'error' => class_basename($e)]);
    }
}
