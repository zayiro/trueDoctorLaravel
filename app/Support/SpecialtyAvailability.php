<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Doctor;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Especialidades que hoy tienen al menos un médico habilitado (mismas reglas que /search).
 * Se usa para el check verde del buscador. Caché corta para no consultar en cada visita.
 */
final class SpecialtyAvailability
{
    private const CACHE_KEY = 'specialties:enabled_ids';
    private const CACHE_TTL = 600; // 10 minutos

    /**
     * Ids de especialidad como llaves (para isset rápido en la vista).
     *
     * @return array<int, true>
     */
    public static function enabledIds(): array
    {
        return Cache::remember(self::CACHE_KEY, self::CACHE_TTL, function (): array {
            // Médico habilitado: activo, aprobado y visible en la búsqueda (sede propia activa o clínica listable).
            $enabledDoctors = Doctor::query()
                ->select('doctors.id')
                ->where('doctors.active', true)
                ->where('doctors.validation_status', 'approved')
                ->where(function ($q) {
                    $q->whereHas('addresses', fn ($a) => $a->where('addresses.status', true)->whereNull('addresses.deleted_at'))
                      ->orWhereHas('clinics', fn ($c) => $c->listable()->where('clinic_doctor.status', 'approved'));
                });

            return DB::table('doctor_specialty')
                ->whereIn('doctor_id', $enabledDoctors)
                ->distinct()
                ->pluck('specialty_id')
                ->mapWithKeys(fn ($id) => [(int) $id => true])
                ->all();
        });
    }

    /** Limpia la caché (útil al aprobar o desactivar un médico). */
    public static function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}