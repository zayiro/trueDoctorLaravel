<?php

declare(strict_types=1);

namespace App\Services\Appointments;

use App\Models\Appointment;
use App\Models\User;
use App\Notifications\AppointmentCancelledNotification;
use App\Services\AppointmentEventSourcing;
use App\Services\AppointmentStateManager;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Throwable;

/**
 * ÚNICA puerta para cancelar una cita. Todos los caminos (paciente, médico, clínica, administrador, API,
 * cambio de estado manual y «cancelar» de la vista previa de la reserva) terminan aquí.
 *
 * - policyFor() / patientWindowError(): la política y el plazo del paciente (¿se permite? ¿con cuántas horas de aviso?).
 *   Solo aplican al paciente: el médico, la clínica y el administrador cancelan sin plazo.
 * - cancel(): cancela por AppointmentStateManager (valida la transición, audita y dispara AppointmentCancelled,
 *   cuyo listener abre el reembolso, elimina la sala y envía los correos). El Zoom lo elimina AppointmentObserver.
 *   Aquí también se avisa a la otra parte dentro de la plataforma (campana): al paciente si cancela el equipo médico,
 *   y al médico y a la clínica si cancela el paciente.
 * - abandonBooking(): botón "Cancelar" de la vista previa de la reserva. Nunca borra: una reserva sin pagar se
 *   libera (igual que el vencimiento por falta de pago), una cita pagada se rechaza y una confirmada sin pago
 *   pasa por la cancelación normal.
 *
 * Actores: patient | doctor | clinic | admin | system.
 */
class AppointmentCancellationService
{
    public const ACTORS = ['patient', 'doctor', 'clinic', 'admin', 'system'];

    public function __construct(private readonly AppointmentStateManager $states)
    {
    }

    /** El actor que corresponde al rol de un usuario (cualquier rol desconocido actúa como profesional). */
    public static function actorForUser(?object $user): string
    {
        return match ($user->role ?? null) {
            'patient' => 'patient',
            'clinic'  => 'clinic',
            'admin'   => 'admin',
            default   => 'doctor',
        };
    }

    /** @return array{allowed: bool, notice_hours: int} */
    public function policyFor(Appointment $appointment): array
    {
        return BookingSettings::cancellationPolicy($appointment);
    }

    /**
     * Mensaje de error si el PACIENTE no puede cancelar ahora (cita ya empezada, política que no lo permite o
     * menos horas de aviso de las exigidas); null si puede. El plazo se mide en la zona horaria de la cita.
     * Es la única definición de esa ventana: la usan cancel() y la API.
     */
    public function patientWindowError(Appointment $appointment): ?string
    {
        $appointment->loadMissing(['doctor.settings', 'clinic.settings']);

        $tz    = \App\Support\Tz::of($appointment);
        $now   = Carbon::now($tz);
        $start = Carbon::parse($appointment->date->format('Y-m-d') . ' ' . $appointment->start_time, $tz);

        if ($now->greaterThanOrEqualTo($start)) {
            return 'No es posible cancelar una consulta médica que ya se encuentra en desarrollo o que pertenece al pasado.';
        }

        $policy = $this->policyFor($appointment);

        if (!$policy['allowed']) {
            return 'Las políticas vigentes no permiten la cancelación autónoma de citas. Contacta soporte.';
        }

        $hours = $policy['notice_hours'];
        if ($now->diffInHours($start, false) < $hours) {
            return "Las políticas de este centro médico o especialista exigen un mínimo de {$hours} horas de anticipación para cancelar el turno.";
        }

        return null;
    }

    /**
     * @param string      $actor  'patient' (respeta política y plazo), 'doctor', 'clinic', 'admin' o 'system' (sin plazo)
     * @param string|null $motivo texto libre del motivo (opcional)
     * @param string      $origin 'web' o 'api'
     */
    public function cancel(Appointment $appointment, string $actor, ?string $motivo = null, string $origin = 'web'): CancellationResult
    {
        if (!in_array($actor, self::ACTORS, true)) {
            $actor = 'doctor';
        }

        $appointment->loadMissing(['doctor.settings', 'clinic.settings']);

        if (!$appointment->isActive()) {
            return CancellationResult::failure('Esta consulta ya no se puede cancelar.');
        }

        if ($actor === 'patient' && ($error = $this->patientWindowError($appointment)) !== null) {
            return CancellationResult::failure($error);
        }

        $reason = $this->reasonFor($actor, $motivo, $origin);

        try {
            $this->states->transitionTo(
                $appointment,
                'cancelled',
                $reason,
                ['notes' => ($appointment->notes ? $appointment->notes . "\n" : '') . "[Auditoría: {$reason}]"],
                $this->eventActor($actor)
            );
        } catch (InvalidArgumentException $e) {
            return CancellationResult::failure($e->getMessage());
        }

        $actor === 'patient' ? $this->notifyProvider($appointment) : $this->notifyPatient($appointment, $actor);

        if ($origin === 'api') {
            try {
                AppointmentEventSourcing::recordCancelled($appointment, 'Cancelada vía API Gateway');
            } catch (Throwable $e) {
                Log::warning('cancel.audit_failed', ['appointment_id' => $appointment->id, 'error' => $e->getMessage()]);
            }
        }

        return CancellationResult::success('La consulta médica ha sido cancelada.', 'cancelled');
    }

    public function abandonBooking(Appointment $appointment, string $actor): CancellationResult
    {
        $status  = $this->raw($appointment->status);
        $payment = $this->raw($appointment->payment_status);

        if (!in_array($status, ['pending', 'confirmed'], true)) {
            return CancellationResult::success('', 'noop'); // ya estaba cancelada o completada: no hay nada que hacer
        }

        $notPaidMessage = 'Esta cita ya está pagada. Para cancelarla usa "Cancelar" en Mis citas; si corresponde, se te devolverá el pago.';

        if ($payment === 'paid') {
            return CancellationResult::failure($notPaidMessage);
        }

        if ($status === 'pending' && $payment === 'pending' && $appointment->paid_at === null) {
            // Atómico, igual que el vencimiento por falta de pago: si el pago se confirma justo ahora, no toca nada.
            $released = Appointment::whereKey($appointment->id)
                ->where('status', 'pending')
                ->where('payment_status', 'pending')
                ->whereNull('paid_at')
                ->update(['status' => 'cancelled', 'payment_status' => 'cancelled']);

            if (!$released) {
                return CancellationResult::failure('Tu pago se está confirmando. Revisa tu cita en unos segundos en Mis citas.');
            }

            try {
                AppointmentEventSourcing::recordCancelled($appointment, 'Reserva abandonada por el usuario antes de pagar.');
            } catch (Throwable $e) {
                Log::warning('cancel.audit_failed', ['appointment_id' => $appointment->id, 'error' => $e->getMessage()]);
            }

            return CancellationResult::success('', 'released');
        }

        // Confirmada y sin pago (presencial): cancelación normal, con plazo (si es el paciente), aviso y auditoría.
        return $this->cancel($appointment, $actor);
    }

    /** Texto de auditoría (queda en las notas de la cita y en el historial de estados). */
    public function reasonFor(string $actor, ?string $motivo, string $origin = 'web'): string
    {
        $motivo = $motivo !== null ? trim($motivo) : null;
        $motivo = $motivo === '' ? null : $motivo;

        if ($origin === 'api') {
            return 'Cancelada vía API Gateway' . ($motivo ? ". Motivo: {$motivo}" : '');
        }

        if ($actor === 'patient') {
            return $motivo
                ? 'Cancelado por el paciente. Motivo: ' . $motivo
                : 'Cancelado de forma autónoma por el paciente desde la plataforma web.';
        }

        $who = match ($actor) {
            'clinic' => 'la clínica',
            'admin'  => 'el administrador',
            'system' => 'el sistema',
            default  => 'el profesional',
        };

        return $motivo
            ? "Cancelado por {$who}. Motivo: {$motivo}"
            : "Cancelado por {$who} desde la plataforma.";
    }

    /**
     * Lo que se manda al evento AppointmentCancelled (reembolso y correos): quién canceló de verdad (patient, doctor, clinic,
     * admin o system), para que el correo, el reembolso y la campana digan lo mismo que el motivo. Un valor desconocido cuenta como «doctor».
     */
    private function eventActor(string $actor): string
    {
        return in_array($actor, self::ACTORS, true) ? $actor : 'doctor';
    }

    /** Campana para el paciente cuando cancela el equipo médico. */
    private function notifyPatient(Appointment $appointment, string $actor = 'doctor'): void
    {
        try {
            $appointment->loadMissing('patient.user');
            $appointment->patient?->user?->notify(new AppointmentCancelledNotification($appointment, $actor));
        } catch (Throwable $e) {
            Log::warning('cancel.notify_failed', ['appointment_id' => $appointment->id, 'error' => $e->getMessage()]);
        }
    }

    /** Campana para el médico (y para la clínica, si la cita es de una clínica) cuando cancela el paciente. */
    private function notifyProvider(Appointment $appointment): void
    {
        try {
            $appointment->loadMissing(['doctor.user', 'clinic.user']);

            $users = [];
            foreach ([$appointment->doctor?->user, $appointment->clinic_id ? $appointment->clinic?->user : null] as $user) {
                if ($user instanceof User && !isset($users[$user->id])) {
                    $users[$user->id] = $user;
                }
            }

            foreach ($users as $user) {
                $user->notify(new AppointmentCancelledNotification($appointment, 'patient'));
            }
        } catch (Throwable $e) {
            Log::warning('cancel.notify_failed', ['appointment_id' => $appointment->id, 'error' => $e->getMessage()]);
        }
    }

    private function raw(mixed $value): string
    {
        return $value instanceof \BackedEnum ? (string) $value->value : (string) $value;
    }
}
