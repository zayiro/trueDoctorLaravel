<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Appointment;
use App\Services\Appointments\AppointmentSmsReminders;
use App\Services\SmsService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * agenda-sms: envía UN SMS de una cita (confirmación, recordatorio o reprogramación).
 * No decide nada: pregunta a AppointmentSmsReminders si todavía corresponde y, si es así, lo manda por SmsService
 * (que ya elige el proveedor y el respaldo). Nunca envía dos veces el mismo SMS.
 */
class SendAppointmentSms implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    /** SmsService ya reintenta 3 veces dentro; repetir el trabajo entero podría duplicar el SMS. */
    public int $tries = 1;

    public function __construct(
        public int $appointmentId,
        public string $kind,
        public string $signature,
        public int $minutes = 0
    ) {
    }

    public function handle(AppointmentSmsReminders $reminders, SmsService $sms): void
    {
        $appointment = Appointment::with(['patient.user'])->find($this->appointmentId);

        $message = $appointment ? $reminders->messageFor($appointment, $this->kind, $this->signature, $this->minutes) : null;

        if ($message === null) {
            Log::info('SMS de cita descartado: ya no corresponde', ['appointment_id' => $this->appointmentId, 'kind' => $this->kind]);

            return;
        }

        $once = "appointment_sms:{$this->appointmentId}:{$this->kind}:{$this->minutes}:{$this->signature}";
        if (!Cache::add($once, 1, now()->addDays(3))) {
            return; // este mismo SMS ya salió
        }

        $phone = $sms->normalizePhoneNumber($message['phone']);
        if (!$phone) {
            Log::warning('SMS de cita: número inválido', ['appointment_id' => $this->appointmentId, 'to' => '***' . substr($message['phone'], -4)]);

            return;
        }

        if (!$sms->sendWithRetry($phone, $message['text'], 3)) {
            Cache::forget($once);
            $this->fail(new \RuntimeException('No se pudo enviar el SMS de la cita ' . $this->appointmentId . ' (' . $this->kind . ').'));
        }
    }
}
