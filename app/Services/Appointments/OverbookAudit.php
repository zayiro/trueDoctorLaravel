<?php

declare(strict_types=1);

namespace App\Services\Appointments;

use App\Models\Appointment;
use App\Services\AppointmentEventSourcing;
use App\Services\Availability\Slot;
use DomainException;

/**
 * Sobrecupo: una cita agendada o movida POR EL PERSONAL (médico, clínica o administrador) en un día que ya llegó al tope diario.
 *
 * Es la única definición de la regla del motivo y del registro. El motor solo ofrece el turno como «sobrecupo» (nunca a pacientes,
 * y nunca salta choques, ausencias ni festivos); quien agenda debe dar el motivo y queda en el historial de la cita:
 * quién lo autorizó, el tope del día y cuántas citas ya había.
 */
final class OverbookAudit
{
    public const EVENT = 'overbooked';
    public const MIN_REASON = 5;
    public const MAX_REASON = 255;

    /** @throws DomainException si falta el motivo */
    public static function requireReason(?string $reason): string
    {
        $clean = trim((string) $reason);

        if (mb_strlen($clean) < self::MIN_REASON) {
            throw new DomainException('Este día ya llegó al tope de citas. Para agendar un sobrecupo escribe el motivo (mínimo ' . self::MIN_REASON . ' letras).');
        }

        return mb_substr($clean, 0, self::MAX_REASON);
    }

    /** @param string $action 'created' (cita nueva) o 'rescheduled' (cita movida) */
    public static function record(Appointment $appointment, Slot $slot, string $reason, string $action): void
    {
        $cap = $slot->meta['cap'] ?? null;
        $booked = $slot->meta['booked'] ?? null;
        $user = auth()->user();

        AppointmentEventSourcing::recordEvent(
            $appointment,
            self::EVENT,
            [
                'action'            => $action,
                'reason'            => $reason,
                'daily_cap'         => $cap,
                'appointments_that_day' => $booked,
                'slot_start'        => $slot->start->format('Y-m-d H:i'),
                'authorized_by'     => $user?->id,
                'authorized_role'   => $user?->role,
            ],
            'Sobrecupo autorizado' . ($cap !== null ? " (tope {$cap}, ya había {$booked})" : '') . ": {$reason}"
        );
    }
}
