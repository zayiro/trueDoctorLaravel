<?php

namespace App\Services\DoctorAi;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * chatmed: ÚNICO lugar donde se decide si el médico puede ver y usar el asistente clínico en una cita.
 *
 * Reglas: función encendida en el admin · el usuario es el médico de la cita · la cita no está cancelada,
 * expirada ni en «no asistió» · y estamos entre start_time y end_time de la cita (en la zona de la cita).
 * El plan solo decide cuántas preguntas por cita: gratuito → doctor_ai_max_messages_free;
 * de pago (plan del médico, o plan de la clínica de esa cita) → doctor_ai_max_messages_paid.
 */
class DoctorAiAccess
{
    public const BAD_STATUSES = ['cancelled', 'expired', 'no_show'];

    /**
     * @return array{ok: bool, reason: ?string, message: ?string, tier: string, max: int, window: ?array}
     */
    public function check(?User $user, Appointment $appointment, ?\DateTimeInterface $now = null): array
    {
        $e = $this->evaluate($user, $appointment, $now);

        if ($e['reason'] === null && $e['state'] !== 'open') {
            $e['reason'] = $e['state']; // 'before' | 'after'
        }

        if ($e['reason'] !== null) {
            return ['ok' => false, 'reason' => $e['reason'], 'message' => $this->message($e['reason']), 'tier' => 'free', 'max' => 0, 'window' => $e['window']];
        }

        $tier = $this->tier($e['doctor'], $appointment);

        return ['ok' => true, 'reason' => null, 'message' => null, 'tier' => $tier, 'max' => DoctorAiSettings::maxMessages($tier), 'window' => $e['window']];
    }

    /**
     * Datos para dibujar el panel: null si no hay que mostrarlo (apagado, no es su cita, ya terminó, etc.).
     * Antes de empezar la cita devuelve los datos (el panel se descubre solo al llegar la hora). Nunca lanza.
     *
     * @return array<string, mixed>|null
     */
    public function panel(?User $user, Appointment $appointment): ?array
    {
        try {
            $e = $this->evaluate($user, $appointment, null);

            if ($e['reason'] !== null || $e['state'] === 'after') {
                return null;
            }

            $now = time();
            $tier = $this->tier($e['doctor'], $appointment);

            return [
                'stateUrl' => route('partner.ai-assistant.state', $appointment->id),
                'messageUrl' => route('partner.ai-assistant.message', $appointment->id),
                'csrf' => csrf_token(),
                'startsIn' => max(0, $e['window']['start']->getTimestamp() - $now),
                'endsIn' => max(0, $e['window']['end']->getTimestamp() - $now),
                'max' => DoctorAiSettings::maxMessages($tier),
                'maxChars' => max(100, DoctorAiSettings::int('doctor_ai_max_chars')),
            ];
        } catch (\Throwable) {
            return null;
        }
    }

    /** Preguntas que el médico ya hizo hoy (suma de sus chats creados hoy; sobrevive al borrado del contenido). */
    public function dailyUsed(Doctor $doctor): int
    {
        return (int) DB::table('doctor_ai_chats')
            ->where('doctor_id', $doctor->id)
            ->where('created_at', '>=', now()->startOfDay())
            ->sum('user_message_count');
    }

    /** 'paid' si el plan del médico, o el de la clínica de esta cita (médico aprobado en ella), no es gratuito. */
    public function tier(Doctor $doctor, Appointment $appointment): string
    {
        if ((float) ($doctor->settings?->plan?->price ?? 0) > 0) {
            return 'paid';
        }

        if ($appointment->clinic_id) {
            $paidClinic = DB::table('clinic_doctor as cd')
                ->join('clinic_settings as cs', 'cs.clinic_id', '=', 'cd.clinic_id')
                ->join('plans as p', 'p.id', '=', 'cs.plan_id')
                ->where('cd.doctor_id', $doctor->id)
                ->where('cd.clinic_id', $appointment->clinic_id)
                ->where('cd.status', 'approved')
                ->where('p.price', '>', 0)
                ->exists();

            if ($paidClinic) {
                return 'paid';
            }
        }

        return 'free';
    }

    /** @return array{reason: ?string, state: ?string, window: ?array, doctor: ?Doctor} */
    private function evaluate(?User $user, Appointment $appointment, ?\DateTimeInterface $now): array
    {
        $out = ['reason' => null, 'state' => null, 'window' => null, 'doctor' => null];

        if (! DoctorAiSettings::enabled()) {
            return ['reason' => 'disabled'] + $out;
        }

        $doctor = ($user && $user->role === 'doctor') ? $user->doctor : null;
        if (! $doctor || (int) $appointment->doctor_id !== (int) $doctor->id) {
            return ['reason' => 'forbidden'] + $out;
        }
        $out['doctor'] = $doctor;

        $status = $appointment->status instanceof \BackedEnum ? $appointment->status->value : (string) $appointment->status;
        if (in_array($status, self::BAD_STATUSES, true)) {
            return ['reason' => 'status'] + $out;
        }

        $date = $appointment->date instanceof \DateTimeInterface ? $appointment->date->format('Y-m-d') : (string) $appointment->date;
        $window = DoctorAiWindow::compute($date, (string) $appointment->start_time, (string) $appointment->end_time, (int) $appointment->duration, (string) $appointment->timezone);
        if (! $window) {
            return ['reason' => 'window'] + $out;
        }

        $out['window'] = $window;
        $out['state'] = DoctorAiWindow::state($window, $now ?? new \DateTimeImmutable('now'));

        return $out;
    }

    private function message(string $reason): string
    {
        return match ($reason) {
            'before' => 'El asistente se habilita cuando empieza la cita.',
            'after' => 'La cita ya terminó: el asistente se cerró.',
            'forbidden' => 'Solo el médico de esta cita puede usar el asistente.',
            'status' => 'El asistente no está disponible para esta cita.',
            default => 'El asistente clínico no está disponible en este momento.',
        };
    }
}
