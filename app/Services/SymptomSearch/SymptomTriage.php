<?php

declare(strict_types=1);

namespace App\Services\SymptomSearch;

use App\Models\Specialty;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use OpenAI\Laravel\Facades\OpenAI;

/**
 * Triage de IA de un síntoma (OpenAI y, si falla, DeepSeek): decide si es un síntoma, si es un tema sensible,
 * la especialidad y la urgencia. Es el ÚNICO lugar que habla con la IA para esto; el buscador y el chat lo usan
 * a través de SymptomCatalog. No guarda nada en la base de datos (solo caché).
 */
class SymptomTriage
{
    public const CACHE_HOURS = 24;

    public static function cacheKey(string $clean): string
    {
        return 'triage_' . (Str::slug($clean) ?: md5($clean));
    }

    /** Respuesta ya guardada en caché (también las de «no es un síntoma»), o null si hay que consultar a la IA. */
    public function cached(string $clean): ?array
    {
        $t = Cache::get(self::cacheKey($clean));

        return is_array($t) && $t !== [] ? $t : null;
    }

    /**
     * Consulta a la IA. Devuelve ['es_sintoma' => false] si no es un síntoma, o el triage normalizado.
     * Lanza excepción si la IA falla o responde algo inutilizable (nada se guarda en caché en ese caso).
     */
    public function analyze(string $clean): array
    {
        $names = implode(', ', array_keys(Specialty::pluck('id', 'name')->toArray()));

        $triage = $this->callAiTriage($clean, $names);

        // La IA decide si el texto es un síntoma. Si no lo es: se recuerda 24 h y no se publica nada.
        if (is_array($triage) && ! SymptomText::isSymptom($triage)) {
            $notSymptom = ['es_sintoma' => false];
            Cache::put(self::cacheKey($clean), $notSymptom, now()->addHours(self::CACHE_HOURS));

            return $notSymptom;
        }

        $this->validateTriageResponse($triage);
        $triage = SymptomText::normalize($triage);

        // La especialidad debe existir en el catálogo; si no, medicina general.
        $slugsValidos = Specialty::pluck('name', 'slug')->all();
        if (! isset($slugsValidos[$triage['especialidad_slug']])) {
            $fallback = isset($slugsValidos['medicina-general']) ? 'medicina-general' : (string) array_key_first($slugsValidos);
            $triage['especialidad_slug']     = $fallback;
            $triage['especialidad_correcta'] = $slugsValidos[$fallback] ?? $triage['especialidad_correcta'];
        }

        Cache::put(self::cacheKey($clean), $triage, now()->addHours(self::CACHE_HOURS));

        return $triage;
    }

    protected function callAiTriage(string $queryStr, string $especialidades): array
    {
        try {
            return $this->callOpenAi($queryStr, $especialidades);
        } catch (\Exception $e) {
            Log::warning('OpenAI falló, activando fallback a DeepSeek: ' . mb_substr($e->getMessage(), 0, 200));

            return $this->callDeepSeek($queryStr, $especialidades);
        }
    }

    protected function callOpenAi(string $queryStr, string $especialidades): array
    {
        $response = OpenAI::chat()->create([
            'model'       => config('services.openai.vision_model'),
            'temperature' => 0.2,
            'max_tokens'  => 500,
            'messages'    => [
                ['role' => 'system', 'content' => SymptomText::systemPrompt($especialidades)],
                ['role' => 'user',   'content' => SymptomText::userMessage($queryStr)],
            ],
            'response_format' => [
                'type'        => 'json_schema',
                'json_schema' => [
                    'name'   => 'triage_medico_saas',
                    'strict' => true,
                    'schema' => SymptomText::schema(),
                ],
            ],
        ]);

        $decoded = json_decode((string) $response->choices[0]->message->content, true);

        if (! is_array($decoded) || $decoded === []) {
            throw new \RuntimeException('OpenAI devolvió una respuesta vacía o no parseable.');
        }

        return $decoded;
    }

    protected function callDeepSeek(string $queryStr, string $especialidades): array
    {
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . config('services.deepseek.key'),
            'Content-Type'  => 'application/json',
        ])->post(config('services.deepseek.url'), [
            'model'    => config('services.deepseek.vision_model'),
            'messages' => [
                ['role' => 'system', 'content' => SymptomText::systemPrompt($especialidades) . "\nResponde SOLO en JSON válido, sin bloques de código ni explicaciones."],
                ['role' => 'user',   'content' => SymptomText::userMessage($queryStr) . "\nCampos del JSON: es_sintoma (boolean), tema_sensible (boolean), especialidad_correcta, especialidad_slug, urgencia (Alta|Media|Baja), consejo, seo_title, seo_description."],
            ],
            'temperature' => 0.3,
        ]);

        if (! $response->successful()) {
            throw new \RuntimeException('DeepSeek también falló: HTTP ' . $response->status());
        }

        $content = $response->json('choices.0.message.content');
        $content = preg_replace('/^```json\s*/i', '', trim((string) $content));
        $content = preg_replace('/```$/', '', trim((string) $content));

        $decoded = json_decode((string) $content, true);

        if (! is_array($decoded) || $decoded === []) {
            throw new \RuntimeException('DeepSeek devolvió una respuesta vacía o no parseable.');
        }

        return $decoded;
    }

    /** Sin el texto del usuario en el mensaje de error (este servicio también lo usa el chat de salud). */
    protected function validateTriageResponse(?array $triage): void
    {
        $required = ['especialidad_correcta', 'especialidad_slug', 'urgencia', 'consejo', 'seo_title', 'seo_description'];

        if (! is_array($triage)) {
            throw new \RuntimeException('La IA devolvió una respuesta no parseable para el triage de síntomas.');
        }

        foreach ($required as $field) {
            if (empty($triage[$field])) {
                throw new \RuntimeException("Campo requerido '{$field}' ausente en la respuesta de IA del triage de síntomas.");
            }
        }
    }
}
