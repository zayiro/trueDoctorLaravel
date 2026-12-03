<?php

declare(strict_types=1);

namespace App\Services\SymptomSearch;

use App\Models\IndexedSymptom;
use App\Models\Specialty;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * ÚNICA puerta de escritura de la tabla indexed_symptoms (síntomas públicos /sintomas/{slug}).
 *
 * Quien necesite guardar un síntoma (el buscador, el chat de salud IA, el panel admin, lo que venga) llama aquí.
 * Nadie más escribe en la tabla. Este servicio:
 *   - aplica SIEMPRE las mismas reglas de publicación (SymptomText::publishable): es síntoma (los temas sensibles también se publican),
 *     texto corto y limpio, sin correos, enlaces ni números;
 *   - deduplica por slug y suma al contador (search_count) cuando el síntoma ya existe;
 *   - resiste las carreras (dos personas buscan lo mismo a la vez);
 *   - nunca lanza error a quien lo llama: indexar no debe romper una búsqueda ni un informe.
 *
 * PRIVACIDAD: no recibe ni guarda ids de sesión, de paciente ni de usuario. Solo el texto genérico del síntoma.
 */
class SymptomCatalog
{
    public function __construct(private readonly SymptomTriage $triage)
    {
    }

    /** Buscador: el triage ya se calculó; publica la página si cumple las reglas. */
    public function recordFromTriage(string $raw, string $clean, array $triage): ?IndexedSymptom
    {
        try {
            $slug = Str::slug($clean);

            if (! SymptomText::publishable($raw, $clean, $triage, $slug)) {
                return null;
            }

            return $this->createOrBump($slug, [
                'search_query'    => $clean,
                'specialty_id'    => $this->specialtyId($triage),
                'seo_title'       => $triage['seo_title'] ?? null,
                'seo_description' => $triage['seo_description'] ?? null,
                'urgency_level'   => $triage['urgencia'] ?? null,
                'ai_advice'       => $triage['consejo'] ?? null,
            ]);
        } catch (Throwable $e) {
            Log::warning('symptoms.record_failed', ['error' => mb_substr($e->getMessage(), 0, 200)]);

            return null;
        }
    }

    /**
     * Otros módulos (p. ej. el chat de salud IA): solo llega un TÉRMINO genérico («dolor de cabeza intenso»).
     * Se limpia, se descarta si parece dato personal, se analiza con el mismo triage y pasa por las mismas reglas.
     * El log nunca incluye el término ni de dónde salió.
     */
    public function recordTerm(string $term, string $source = 'module'): ?IndexedSymptom
    {
        try {
            $clean = SymptomText::clean($term);

            if (mb_strlen($clean) < 3 || ! SymptomText::hasLetters($clean) || SymptomText::personalData($term)) {
                return null;
            }

            $triage = $this->triage->cached($clean) ?? $this->triage->analyze($clean);

            if (! SymptomText::isSymptom($triage)) {
                return null;
            }

            return $this->recordFromTriage($term, $clean, $triage);
        } catch (Throwable $e) {
            Log::warning('symptoms.term_failed', ['source' => $source, 'error_class' => get_class($e)]);

            return null;
        }
    }

    /** Panel admin: alta manual (el admin decide; se respeta el slug que escriba o se genera). */
    public function createManual(array $data): IndexedSymptom
    {
        if (empty($data['slug']) && ! empty($data['search_query'])) {
            $data['slug'] = Str::slug((string) $data['search_query']);
        }

        return IndexedSymptom::create($data);
    }

    /**
     * Suma una visita/búsqueda. Sin tocar updated_at a propósito: el sitemap usa updated_at como «última modificación»
     * y no debe cambiar solo porque alguien lo consultó.
     */
    public function touch(int $id): void
    {
        try {
            DB::table('indexed_symptoms')->where('id', $id)->increment('search_count');
        } catch (Throwable $e) {
            Log::warning('symptoms.touch_failed', ['error' => mb_substr($e->getMessage(), 0, 200)]);
        }
    }

    private function createOrBump(string $slug, array $attrs): ?IndexedSymptom
    {
        $row = IndexedSymptom::where('slug', $slug)->first();

        if ($row) {
            $this->touch((int) $row->id);

            return $row;
        }

        try {
            return IndexedSymptom::create(['slug' => $slug] + $attrs);
        } catch (QueryException $e) {
            // Carrera: otro proceso lo creó entre la consulta y el guardado (o el texto ya existe con otro slug).
            $row = IndexedSymptom::where('slug', $slug)->orWhere('search_query', $attrs['search_query'])->first();

            if ($row) {
                $this->touch((int) $row->id);

                return $row;
            }

            throw $e;
        }
    }

    private function specialtyId(array $triage): ?int
    {
        $slug = (string) ($triage['especialidad_slug'] ?? '');
        $id = $slug !== '' ? Specialty::where('slug', $slug)->value('id') : null;

        if (! $id && ! empty($triage['especialidad_correcta'])) {
            $id = Specialty::where('name', $triage['especialidad_correcta'])->value('id');
        }

        return $id ? (int) $id : null;
    }
}
