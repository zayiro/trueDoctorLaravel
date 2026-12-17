<?php

declare(strict_types=1);

namespace App\Services\AppointmentBrief;

use App\Services\AI\AiJsonClient;
use App\Services\AiModels\AiModelResolver;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Pide la orientación a la IA con el texto ya limpio del paciente y la devuelve normalizada.
 * Usa el cliente neutro AiJsonClient (OpenAI o Claude según el modelo que eligió el admin) y, si el principal falla,
 * prueba el modelo de respaldo. Nunca recibe nombre, correo, teléfono ni identificación: solo el motivo, la edad y el sexo.
 */
class AiBriefGenerator
{
    private const SCHEMA_NAME = 'orientacion_medica';

    /** Por modelo: con principal + respaldo (35 s + 35 s) cabe dentro del límite de 90 s del job. */
    private const TIMEOUT = 35;

    /**
     * @param string[]|null $models modelos a probar, en orden (solo para pruebas); por defecto, los del admin
     */
    public function __construct(
        private readonly ?AiJsonClient $client = null,
        private readonly ?array $models = null,
    ) {
    }

    /**
     * @return array{data: array, model: string, tokens_in: int, tokens_out: int}
     *
     * @throws Throwable si fallan todos los modelos (se relanza el error del último)
     */
    public function generate(string $motive, ?int $age, ?string $sex): array
    {
        $client = $this->client ?? app(AiJsonClient::class);
        $system = BriefText::systemPrompt(BriefSettings::promptTexts());
        $user = BriefText::userMessage($motive, $age, $sex);

        $last = null;
        foreach ($this->models ?? BriefSettings::models() as $i => $model) {
            try {
                $result = $client->complete(
                    AiModelResolver::providerFor($model),
                    $model,
                    $system,
                    $user,
                    BriefText::schema(),
                    self::SCHEMA_NAME,
                    self::TIMEOUT,
                );

                return [
                    'data'       => BriefText::normalize($result['data']),
                    'model'      => $model,
                    'tokens_in'  => (int) $result['tokens_in'],
                    'tokens_out' => (int) $result['tokens_out'],
                ];
            } catch (Throwable $e) {
                $last = $e;
                // Sin el texto del paciente: solo el modelo, el intento y el motivo técnico del fallo.
                Log::warning('ai_brief.model_failed', [
                    'model'   => $model,
                    'attempt' => $i + 1,
                    'error'   => class_basename($e),
                    'message' => mb_substr($e->getMessage(), 0, 120),
                ]);
            }
        }

        throw $last ?? new RuntimeException('No hay un modelo configurado para la orientación IA');
    }
}