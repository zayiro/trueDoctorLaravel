<?php

namespace App\Http\Controllers;

use App\Models\IndexedSymptom;
use App\Models\Specialty;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Página pública «Mapa del sitio» (/mapa-del-sitio): enlaces agrupados para personas y buscadores.
 * Es una página pública: si algo falla al leer especialidades o síntomas, se muestra igual con lo fijo (nunca un error).
 */
class SiteMapController extends Controller
{
    /** Cuántas guías de síntomas se listan (las más consultadas); el resto está en /sintomas. */
    private const SYMPTOM_LIMIT = 36;

    public function show()
    {
        $specialties = $this->safe('site_map_specialties', fn () => Specialty::where('status', true)
            ->orderBy('name', 'asc')
            ->get(['name', 'slug'])
            ->map(fn ($s) => ['name' => (string) $s->name, 'slug' => (string) $s->slug])
            ->all());

        $symptoms = $this->safe('site_map_symptoms', fn () => IndexedSymptom::orderByDesc('search_count')
            ->orderByDesc('updated_at')
            ->limit(self::SYMPTOM_LIMIT)
            ->get(['search_query', 'slug'])
            ->map(fn ($s) => ['name' => (string) $s->search_query, 'slug' => (string) $s->slug])
            ->all());

        $symptomTotal = (int) $this->safe('site_map_symptom_total', fn () => IndexedSymptom::count(), 0);

        return view('site-map', [
            'specialties'  => $specialties,
            'symptoms'     => $symptoms,
            'symptomTotal' => max($symptomTotal, count($symptoms)),
        ]);
    }

    /** Lee con caché de 1 hora; ante cualquier fallo devuelve el valor por defecto sin tumbar la página. */
    private function safe(string $key, callable $fn, $default = [])
    {
        try {
            return Cache::remember($key, 3600, $fn);
        } catch (Throwable $e) {
            Log::warning('site_map.read_failed', ['key' => $key, 'error_class' => get_class($e)]);

            return $default;
        }
    }
}
