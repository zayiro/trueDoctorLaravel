<?php

declare(strict_types=1);

namespace App\Services\Scheduling;

use App\Models\Appointment;
use App\Models\Unavailability;
use Illuminate\Support\Collection;

/**
 * Reglas de las ausencias del médico (vacaciones, congresos, bloqueos de horas).
 * Una sola definición de «qué citas afecta» y «cuándo dos ausencias se pisan».
 *
 * Una ausencia sin horas es de día completo; con horas, aplica esa franja CADA día del rango.
 * Una ausencia sin sede aplica a todas las sedes del médico.
 */
final class UnavailabilityRules
{
    /**
     * Citas activas (confirmadas o pendientes) que caen dentro de la ausencia. Una sola consulta:
     * sirve igual para un día que para un mes.
     *
     * @return Collection<int, Appointment>
     */
    public static function affectedAppointments(
        int $doctorId,
        string $startDate,
        string $endDate,
        ?string $startTime,
        ?string $endTime,
        ?int $addressId
    ): Collection {
        $start = SlotOverlapChecker::normalizeTime($startTime);
        $end = SlotOverlapChecker::normalizeTime($endTime);

        $query = Appointment::query()
            ->where('doctor_id', $doctorId)
            ->whereBetween('date', [$startDate, $endDate])
            ->whereIn('status', ['confirmed', 'pending'])
            ->when($addressId !== null, fn ($q) => $q->where('address_id', $addressId));

        if ($start !== null && $end !== null) {
            $query->where('start_time', '<', $end)->where('end_time', '>', $start);
        }

        return $query->with('patient.user')->orderBy('date')->orderBy('start_time')->get();
    }

    /**
     * ¿Ya existe una ausencia del mismo alcance (misma sede, o ambas globales) que se pise con esta?
     * Si cualquiera de las dos es de día completo, se pisan.
     */
    public static function overlapsExisting(
        int $doctorId,
        string $startDate,
        string $endDate,
        ?string $startTime,
        ?string $endTime,
        ?int $addressId
    ): bool {
        $start = SlotOverlapChecker::normalizeTime($startTime);
        $end = SlotOverlapChecker::normalizeTime($endTime);
        $fullDay = $start === null || $end === null;

        $existing = Unavailability::query()
            ->where('doctor_id', $doctorId)
            ->where('start_date', '<=', $endDate)
            ->where('end_date', '>=', $startDate)
            ->when($addressId !== null, fn ($q) => $q->where('address_id', $addressId), fn ($q) => $q->whereNull('address_id'))
            ->get();

        foreach ($existing as $other) {
            $otherStart = SlotOverlapChecker::normalizeTime($other->start_time);
            $otherEnd = SlotOverlapChecker::normalizeTime($other->end_time);

            if ($fullDay || $otherStart === null || $otherEnd === null) {
                return true;
            }

            if (SlotOverlapChecker::intervalsOverlap($start, $end, $otherStart, $otherEnd)) {
                return true;
            }
        }

        return false;
    }
}
