<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Appointment;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

/**
 * agenda-hoy: cuántas citas tiene HOY el usuario que está viendo el menú.
 *
 *  - doctor  → sus citas (appointments.doctor_id)
 *  - clínica → las citas de la clínica (appointments.clinic_id)
 *  - paciente → sus citas (appointments.patient_id)
 *  - cualquier otro rol → 0
 *
 * Cuenta citas confirmadas y completadas del día. No cuenta pendientes de pago, canceladas, expiradas ni «no asistió».
 * «Hoy» se mide en la zona del negocio (Tz::business()). Se guarda en caché 60 s por usuario para no consultar la base
 * en cada clic. Nunca lanza: si algo falla devuelve 0 y el menú se ve igual que antes.
 */
final class AgendaToday
{
    public const STATUSES = ['confirmed', 'completed'];

    public const TTL_SECONDS = 60;

    public static function count(?User $user): int
    {
        if (! $user) {
            return 0;
        }

        try {
            $today = now(Tz::business())->toDateString();

            return (int) Cache::remember(
                "agenda-today:{$user->id}:{$user->role}:{$today}",
                self::TTL_SECONDS,
                fn () => self::query($user, $today)
            );
        } catch (\Throwable) {
            return 0;
        }
    }

    /** Conteo directo (sin caché) para una fecha Y-m-d. */
    public static function query(User $user, string $date): int
    {
        $q = Appointment::query()->whereDate('date', $date)->whereIn('status', self::STATUSES);

        $id = match ($user->role) {
            'doctor' => $user->doctor?->id,
            'clinic' => $user->clinic?->id,
            'patient' => $user->patient?->id,
            default => null,
        };

        if (! $id) {
            return 0;
        }

        $q->where(match ($user->role) {
            'doctor' => 'doctor_id',
            'clinic' => 'clinic_id',
            default => 'patient_id',
        }, $id);

        return (int) $q->count();
    }
}
