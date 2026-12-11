<?php

declare(strict_types=1);

namespace App\Services\Scheduling;

use App\Models\Schedule;

/**
 * Matemática de horas y detección de solapamientos al CONFIGURAR la agenda (horarios y ausencias).
 *
 * No calcula disponibilidad de turnos: eso lo hace únicamente
 * App\Services\Availability\AvailabilityResolver.
 *
 * Fórmula universal de intersección de intervalos:
 *   (StartA < EndB) AND (EndA > StartB)
 * Dos bloques que se tocan (uno termina a las 12:00 y el otro empieza a las 12:00) NO se solapan.
 */
final class SlotOverlapChecker
{
    /**
     * Lleva una hora a 'HH:MM:SS'. Acepta 'HH:MM' y 'HH:MM:SS'; devuelve null si no es una hora válida.
     * Sin esto, '09:00' y '09:00:00' se comparan mal como texto.
     */
    public static function normalizeTime(?string $time): ?string
    {
        if ($time === null || !preg_match('/^([01]\d|2[0-3]):([0-5]\d)(?::([0-5]\d))?$/', trim($time), $m)) {
            return null;
        }

        return sprintf('%s:%s:%s', $m[1], $m[2], $m[3] ?? '00');
    }

    /**
     * Devuelve el bloque horario del doctor con el que choca un rango, o null si no choca.
     *
     * REGLA ÚNICA (la usan el consultorio particular y la clínica):
     *  - Cuenta TODA la agenda del doctor: su consultorio y todas las clínicas donde trabaja.
     *  - Dos bloques presenciales no pueden cruzarse, y dos virtuales tampoco.
     *  - Uno presencial y uno virtual SÍ pueden coincidir: el motor de disponibilidad cuenta las citas del
     *    doctor en cualquier sede, así que no puede tener dos citas a la vez aunque los bloques se crucen.
     *
     * @param string $start 'HH:MM:SS'
     * @param string $end   'HH:MM:SS'
     */
    public static function scheduleConflict(
        int $doctorId,
        int $day,
        string $start,
        string $end,
        string $addressType,
        ?int $excludeScheduleId = null
    ): ?Schedule {
        return Schedule::query()
            ->where('doctor_id', $doctorId)
            ->where('day', $day)
            ->where('is_active', true)
            ->when($excludeScheduleId !== null, fn ($q) => $q->where('id', '!=', $excludeScheduleId))
            ->where('start_time', '<', $end)
            ->where('end_time', '>', $start)
            ->whereHas('address', fn ($address) => $address->where('type', $addressType))
            ->with('address')
            ->orderBy('start_time')
            ->first();
    }

    /**
     * Fórmula universal de intersección de intervalos (núcleo matemático).
     * Dos intervalos [a, b) y [c, d) se solapan SI Y SOLO SI: a < d AND b > c
     *
     * Las horas deben venir en el mismo formato (use normalizeTime antes).
     */
    public static function intervalsOverlap(
        string $startA,
        string $endA,
        string $startB,
        string $endB
    ): bool {
        return $startA < $endB && $endA > $startB;
    }
}
