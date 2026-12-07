<?php

namespace App\Services\AI\Drivers;

use App\Services\AI\Contracts\AIScribeDriver;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class DeepSeekDriver implements AIScribeDriver, \App\Services\AI\Contracts\ReportsUsage
{
    public function __construct(
        protected string $apiKey,
        protected string $model   = 'deepseek-chat',
        protected int    $timeout = 90,
    ) {}

    public function name(): string
    {
        return 'deepseek';
    }

    /** Consumo de la última estructuración: tokens que entraron y salieron (suma de todos sus intentos). */
    private array $usage = [];

    public function lastUsage(): array
    {
        return $this->usage;
    }

    /**
     * Estructura la transcripción en los campos del formato de nota elegido (primera consulta, DAP, nota libre...).
     * La instrucción sale de la plantilla (config/clinical_notes.php); la respuesta se filtra a las claves de esa plantilla.
     */
    public function structureNote(string $transcript, string $noteFormat, ?\App\Services\AI\ScribeOptions $options = null): array
    {
        $this->usage = ['input_tokens' => 0, 'output_tokens' => 0, 'model' => $this->model];

        if (empty($this->apiKey)) {
            throw new \RuntimeException('DeepSeek: API key no configurada.');
        }

        $options ??= \App\Services\AI\ScribeOptions::make(null, null, null);
        $system  = \App\Services\AI\ScribePrompt::system($noteFormat, $options);
        $decoded = $this->callJson($system, \App\Services\AI\ScribePrompt::userMessage($transcript, $options));

        $allowedEntryTypes = ['consultation', 'follow_up', 'emergency', 'note'];

        return [
            'entry_type' => in_array($decoded['entry_type'] ?? null, $allowedEntryTypes, true)
                ? $decoded['entry_type']
                : 'consultation',
            'cie10_code' => (string) ($decoded['cie10_code'] ?? ''),
            'fields'     => \App\Support\ClinicalNotes\ClinicalNoteFormats::sanitizeAi(
                $noteFormat,
                is_array($decoded['fields'] ?? null) ? $decoded['fields'] : []
            ),
        ];
    }

    /**
     * Llama a DeepSeek pidiendo JSON y reintenta una vez si la respuesta no es un JSON válido.
     */
    protected function callJson(string $system, string $user): array
    {
        for ($attempt = 1; $attempt <= 2; $attempt++) {
            $response = Http::withToken($this->apiKey)
                ->timeout($this->timeout)
                ->retry(1, 2000, fn ($e) => $this->shouldRetry($e))
                ->post('https://api.deepseek.com/chat/completions', [
                    'model'           => $this->model,
                    'messages'        => [
                        ['role' => 'system', 'content' => $system],
                        ['role' => 'user',   'content' => $user],
                    ],
                    'response_format' => ['type' => 'json_object'],
                    'temperature'     => 0.1,
                ]);

            if ($response->failed()) {
                Log::error("DeepSeek driver: HTTP {$response->status()} - " . mb_substr(trim((string) preg_replace('/\s+/', ' ', $response->body())), 0, 300));
                throw new \RuntimeException("DeepSeek API falló: HTTP {$response->status()}");
            }

            $this->usage['input_tokens']  = (int) ($this->usage['input_tokens'] ?? 0) + (int) $response->json('usage.prompt_tokens');
            $this->usage['output_tokens'] = (int) ($this->usage['output_tokens'] ?? 0) + (int) $response->json('usage.completion_tokens');

            $raw     = $response->json('choices.0.message.content');
            $decoded = is_string($raw) ? json_decode($raw, true) : null;

            if (is_array($decoded)) {
                return $decoded;
            }

            Log::warning("DeepSeek driver: JSON inválido en el intento {$attempt} (" . (is_string($raw) ? strlen($raw) : 0) . ' caracteres; contenido omitido por privacidad).');
        }

        throw new \RuntimeException('DeepSeek devolvió un JSON inválido tras reintentar.');
    }

    protected function shouldRetry(\Throwable $e): bool
    {
        if ($e instanceof \Illuminate\Http\Client\RequestException) {
            $status = $e->response->status();
            return $status >= 500 || $status === 429;
        }
        return true;
    }
}