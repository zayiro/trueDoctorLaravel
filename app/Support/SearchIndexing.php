<?php

// Qué páginas de especialidad vale la pena indexar: solo las que tienen al menos un médico (o clínica) visible.
// Una sola fuente: el sitemap y la etiqueta robots de /search la consumen; las vistas no deciden nada.
namespace App\Support;

use App\Models\Clinic;
use App\Models\Doctor;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

final class SearchIndexing
{
    private const CACHE_KEY = 'seo_indexable_specialty_slugs';

    /** Slugs de especialidades con al menos un médico visible o una clínica visible con un médico aprobado de esa especialidad. null = no se pudo calcular. */
    public static function slugs(): ?array
    {
        try {
            return Cache::remember(self::CACHE_KEY, 3600, function (): array {
                $slugs = [];

                foreach (Doctor::query()->publiclyVisible()->with('specialties')->get() as $doctor) {
                    foreach ($doctor->specialties as $s) {
                        $slugs[(string) $s->slug] = true;
                    }
                }

                foreach (Clinic::listable()->select(['clinics.id'])->with('doctors.specialties')->get() as $clinic) {
                    foreach ($clinic->doctors as $doctor) {
                        if (($doctor->pivot->status ?? null) !== 'approved' || $doctor->validation_status !== 'approved' || ! $doctor->active) {
                            continue;
                        }
                        foreach ($doctor->specialties as $s) {
                            $slugs[(string) $s->slug] = true;
                        }
                    }
                }

                return array_keys($slugs);
            });
        } catch (\Throwable $e) {
            Log::warning('seo.indexable_specialties_failed', ['error_class' => get_class($e)]);

            return null;
        }
    }

    public static function forget(): void
    {
        try { Cache::forget(self::CACHE_KEY); } catch (\Throwable) {}
    }

    /** Para el sitemap: deja solo las especialidades indexables. Si no se pudo calcular, no quita nada (mejor de más que un sitemap vacío). */
    public static function filter(iterable $specialties): Collection
    {
        $all = collect($specialties);
        $ok = self::slugs();

        return $ok === null ? $all : $all->filter(fn ($s) => in_array((string) $s->slug, $ok, true))->values();
    }

    /** Etiqueta robots de /search: una especialidad sin resultados no se indexa (los enlaces sí se siguen). */
    public static function robots(mixed $specialty, ?int $total): string
    {
        $hasSpecialty = is_string($specialty) && trim($specialty) !== '';

        return ($hasSpecialty && $total === 0) ? 'noindex, follow' : 'index, follow';
    }
}
