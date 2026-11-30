<?php

declare(strict_types=1);

namespace App\Services\AppointmentBrief;

use OpenAI\Laravel\Facades\OpenAI;
use RuntimeException;

/**
 * Llama a OpenAI (SDK openai-php/laravel) con el texto ya limpio del paciente y devuelve la orientación normalizada.
 * Nunca recibe nombre, correo, teléfono ni identificación: solo el motivo, la edad y el sexo.
 */
class AiBriefGenerator
{
    /**
     * @return array{data: array, model: string, tokens_in: int, tokens_out: int}
     */
    public function generate(string $motive, ?int $age, ?string $sex): array
    {
        $model = BriefSettings::model();

        $response = OpenAI::chat()->create([
            'model'           => $model,
            'temperature'     => 0.2,
            'max_tokens'      => 900,
            'messages'        => [
                ['role' => 'system', 'content' => BriefText::systemPrompt()],
                ['role' => 'user', 'content' => BriefText::userMessage($motive, $age, $sex)],
            ],
            'response_format' => [
                'type'        => 'json_schema',
                'json_schema' => [
                    'name'   => 'orientacion_medica',
                    'strict' => true,
                    'schema' => BriefText::schema(),
                ],
            ],
        ]);

        $content = $response->choices[0]->message->content ?? null;
        if (!is_string($content) || trim($content) === '') {
            throw new RuntimeException('Respuesta vacía de OpenAI');
        }

        $json = json_decode($content, true);
        if (!is_array($json)) {
            throw new RuntimeException('La respuesta de OpenAI no es JSON válido');
        }

        $usage = $response->usage ?? null;

        return [
            'data'       => BriefText::normalize($json),
            'model'      => $model,
            'tokens_in'  => (int) ($usage?->promptTokens ?? 0),
            'tokens_out' => (int) ($usage?->completionTokens ?? 0),
        ];
    }
}
