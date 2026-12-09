<?php

declare(strict_types=1);

namespace App\Services\Exams;

use App\Services\AI\AIVisionManager;
use App\Services\AiModels\AiModelResolver;
use Illuminate\Support\Facades\Log;

/**
 * Análisis de un examen (laboratorio o imagenología) con IA: archivos → imágenes → modelo → resultado estructurado.
 * Única fuente de esa lógica: la usan el análisis de pago de /medical-analysis y la lectura de los archivos del perfil.
 * No guarda nada, no borra archivos y no cobra: eso lo decide quien la llama.
 */
class ExamAnalyzer
{
    public const SUPPORTED_LANGUAGES = ['es', 'en', 'fr', 'pt', 'de'];
    public const DEFAULT_LANGUAGE = 'es';

    public const EXAM_TYPES = ['lab', 'xray', 'ultrasound', 'ct', 'mri', 'mammography', 'dicom'];
    public const IMAGING_TYPES = ['xray', 'ct', 'mri', 'ultrasound', 'mammography', 'dicom'];

    /** Documento médico genérico (archivo que el paciente adjunta a su historia): no es un tipo que se venda en /medical-analysis. */
    public const DOCUMENT_TYPE = 'document';

    public const STATUS_OK = 'ok';
    public const STATUS_NO_FILES = 'no_files';
    public const STATUS_NO_IMAGES = 'no_images';

    public function __construct(private readonly ExamImageReader $reader) {}

    /** Idioma válido o el de por defecto. */
    public static function language(string $language): string
    {
        $language = trim(strtolower($language));

        return in_array($language, self::SUPPORTED_LANGUAGES, true) ? $language : self::DEFAULT_LANGUAGE;
    }

    /**
     * Plan de IA del examen: proveedores en orden y el modelo exacto de cada uno.
     * Laboratorio e imagenología tienen cada uno el suyo en el panel; la lógica vive en AiModelResolver.
     *
     * @return array{order: string[], models: array<string,string>}
     */
    public static function planFor(string $examType): array
    {
        $group = in_array($examType, self::IMAGING_TYPES, true) ? 'imaging' : 'lab';

        return AiModelResolver::examPlan($group);
    }

    /**
     * @param  string[]     $filePaths  rutas en el disco privado
     * @param  string|null  $provider   fuerza el proveedor principal (el otro queda de respaldo)
     * @param  string       $label      nombre para los logs (p. ej. «Análisis #12»)
     * @param  int|null     $maxImages  tope de imágenes de esta llamada (nunca más de ExamImageReader::MAX_IMAGES)
     * @return array{status:string, result?:array, provider?:string, model?:string}
     *
     * @throws \Throwable si todos los proveedores de IA fallan (el que llama decide qué hacer)
     */
    public function analyze(array $filePaths, string $examType, string $clinicalReason, string $additionalDetails, string $language, ?string $provider = null, string $label = 'Examen', ?int $maxImages = null): array
    {
        $language = self::language($language);

        [$systemPrompt, $userText] = ExamPrompts::build($language, $clinicalReason, $additionalDetails, $examType);

        if (empty($filePaths)) {
            Log::error("{$label}: no tiene archivos asociados.");

            return ['status' => self::STATUS_NO_FILES];
        }

        $images = $this->reader->fromPaths($filePaths, $examType, $label);

        if (empty($images)) {
            Log::error("{$label}: no se generaron imágenes.");

            return ['status' => self::STATUS_NO_IMAGES];
        }

        // Límite máximo de imágenes
        $cap = max(1, min(ExamImageReader::MAX_IMAGES, $maxImages ?? ExamImageReader::MAX_IMAGES));
        if (count($images) > $cap) {
            Log::warning("{$label}: " . count($images) . " imágenes, truncadas a {$cap}.");
            $images = array_slice($images, 0, $cap);
        }

        $plan = self::planFor($examType);

        $order = $provider
            ? array_unique([$provider, $provider === 'claude' ? 'openai' : 'claude'])
            : $plan['order'];

        $outcome = $this->callVision($systemPrompt, $userText, $images, $order, $plan['models']);

        $result = is_string($outcome['result'])
            ? (json_decode($outcome['result'], true) ?? [])
            : $outcome['result'];

        $allowed = config('ai_specialties.allowed');

        if (!in_array($result['especialidad_slug'] ?? null, $allowed, true)) {
            Log::warning("{$label}: slug de especialidad inválido", ['slug' => $result['especialidad_slug'] ?? null]);
            $result['especialidad_slug'] = config('ai_specialties.fallback');
        }

        $used = (string) $outcome['provider_used'];

        return ['status' => self::STATUS_OK, 'result' => $result, 'provider' => $used, 'model' => (string) ($plan['models'][$used] ?? '')];
    }

    /** Llamada a la IA (separada para poder simularla en las pruebas). */
    protected function callVision(string $systemPrompt, string $userText, array $images, array $order, array $models): array
    {
        return AIVisionManager::analyzeWithFallback($systemPrompt, $userText, $images, $order, $models);
    }
}
