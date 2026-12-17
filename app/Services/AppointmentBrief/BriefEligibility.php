<?php

declare(strict_types=1);

namespace App\Services\AppointmentBrief;

use App\Models\Appointment;
use Illuminate\Support\Carbon;

/**
 * Cuándo una cita puede tener orientación IA:
 *  - función encendida y con clave del proveedor del modelo elegido,
 *  - reservada por el propio paciente en la web (channel = web: vio el aviso),
 *  - creada DESPUÉS de encender la función (las anteriores no vieron el aviso),
 *  - confirmada,
 *  - con un motivo escrito de verdad.
 */
final class BriefEligibility
{
    public static function passes(Appointment $appointment): bool
    {
        if (!BriefSettings::enabled()) {
            return false;
        }

        return self::checks($appointment, BriefSettings::enabledAt());
    }

    /** Las reglas de la cita, sin leer ajustes (probable por separado). */
    public static function checks(Appointment $appointment, ?Carbon $enabledAt): bool
    {
        if ((string) ($appointment->channel ?? '') !== 'web') {
            return false;
        }

        $status = $appointment->status instanceof \BackedEnum ? $appointment->status->value : (string) $appointment->status;
        if ($status !== 'confirmed') {
            return false;
        }

        if ($enabledAt === null || $appointment->created_at === null || $appointment->created_at->lt($enabledAt)) {
            return false;
        }

        return mb_strlen(BriefText::cleanMotive($appointment->notes)) >= 10;
    }
}
