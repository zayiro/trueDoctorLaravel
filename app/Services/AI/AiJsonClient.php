<?php

declare(strict_types=1);

namespace App\Services\AI;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Cliente NEUTRO de IA de solo texto con respuesta JSON estricta (el esquema lo pone quien llama).
 * Los drivers de visión (OpenAIDriver, ClaudeDriver) traen fijo el esquema del informe de laboratorio, por eso no sirven aquí.
 * Usa las MISMAS claves y la misma configuración que ellos (config/services.php). Nunca registra el cuerpo de las respuestas
 * (pueden repetir datos del paciente): solo el proveedor y el código HTTP.
 */
class AiJsonClient
{
    private const MAX_TOKENS = 1800;

    /**
     * @param  string  $provider 'openai' | 'claude' (también 'anthropic')
     * @return array{data: array, tokens_in: int, tokens_out: int}
     *
     * @throws RuntimeException si la llamada falla o la respuesta no es un JSON válido
     */
    public function complete(string $provider, string $model, string $system, string $user, array $schema, string $name = 'respuesta', int $timeout = 40): array
    {
        return match ($provider) {
            'openai'            => $this->openai($model, $system, $user, $schema, $name, $timeout),
            'claude', 'anthropic' => $this->claude($model, $system, $user, $schema, $name, $timeout),
            default             => throw new RuntimeException("Proveedor de IA sin soporte de texto: {$provider}"),
        };
    }

    private function openai(string $model, string $system, string $user, array $schema, string $name, int $timeout): array
    {
        $key = (string) config('services.openai.key');
        if ($key === '') {
            throw new RuntimeException('OpenAI: API key no configurada.');
        }

        $r = Http::withToken($key)->timeout($timeout)->post('https://api.openai.com/v1/chat/completions', [
            'model'           => $model,
            'temperature'     => 0.2,
            'max_tokens'      => self::MAX_TOKENS,
            'messages'        => [['role' => 'system', 'content' => $system], ['role' => 'user', 'content' => $user]],
            'response_format' => ['type' => 'json_schema', 'json_schema' => ['name' => $name, 'strict' => true, 'schema' => $schema]],
        ]);

        if ($r->failed()) {
            Log::warning('ai_json.http_failed', ['provider' => 'openai', 'status' => $r->status()]);
            throw new RuntimeException("OpenAI: HTTP {$r->status()}");
        }

        $content = $r->json('choices.0.message.content');
        $data = is_string($content) ? json_decode($content, true) : null;
        if (!is_array($data)) {
            throw new RuntimeException('OpenAI: respuesta vacía o no es JSON válido');
        }

        return ['data' => $data, 'tokens_in' => (int) $r->json('usage.prompt_tokens', 0), 'tokens_out' => (int) $r->json('usage.completion_tokens', 0)];
    }

    private function claude(string $model, string $system, string $user, array $schema, string $name, int $timeout): array
    {
        $key = (string) config('services.anthropic.key');
        if ($key === '') {
            throw new RuntimeException('Claude: API key no configurada.');
        }

        $r = Http::withHeaders(['x-api-key' => $key, 'anthropic-version' => '2023-06-01', 'content-type' => 'application/json'])
            ->timeout($timeout)->post('https://api.anthropic.com/v1/messages', [
                'model'       => $model,
                'max_tokens'  => self::MAX_TOKENS,
                'system'      => $system . " SIEMPRE debes responder usando la herramienta '{$name}'.",
                'messages'    => [['role' => 'user', 'content' => $user]],
                'tools'       => [['name' => $name, 'description' => 'Entrega el resultado estructurado.', 'input_schema' => $schema]],
                // Sin temperature ni tool_choice forzado: Sonnet 5.5 y Haiku 5.5 los rechazan (igual que en el Chat de Salud IA). La orden de usar la herramienta va en el system.
            ]);

        if ($r->failed()) {
            Log::warning('ai_json.http_failed', ['provider' => 'claude', 'status' => $r->status()]);
            throw new RuntimeException("Claude: HTTP {$r->status()}");
        }

        $content = collect($r->json('content', []));
        $block = $content->firstWhere('type', 'tool_use');
        $data = (is_array($block) && !empty($block['input']) && is_array($block['input'])) ? $block['input'] : null;
        if ($data === null) {
            // Sin herramienta (pasa si el modelo no se fuerza): se aprovecha un JSON escrito en texto, como en el Chat de Salud IA.
            $text = trim((string) $content->where('type', 'text')->pluck('text')->implode("\n"));
            $json = json_decode((string) preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $text), true);
            $data = (is_array($json) && $json !== []) ? $json : null;
        }
        if ($data === null) {
            throw new RuntimeException('Claude: no devolvió la estructura esperada');
        }

        return ['data' => $data, 'tokens_in' => (int) $r->json('usage.input_tokens', 0), 'tokens_out' => (int) $r->json('usage.output_tokens', 0)];
    }
}
