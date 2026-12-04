<?php

namespace App\Services\DoctorAi;

use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * chatmed: llamada a la IA (Anthropic u OpenAI según el modelo) con salida estructurada.
 * Es una copia independiente del cliente del chat de salud del paciente (que no se toca).
 * No envía temperature ni otros parámetros de muestreo (los modelos nuevos los rechazan).
 */
class DoctorAiClient
{
    /**
     * @param  array<int, array{role: string, content: string}>  $messages  historial que empieza con el médico
     * @return array{reply: string, off_topic: bool, tokens_in: int, tokens_out: int, model: string}
     */
    public function ask(string $model, string $system, array $messages): array
    {
        $provider = config("doctor_ai.models.{$model}.provider") ?? (str_starts_with($model, 'gpt-') ? 'openai' : 'anthropic');

        return $provider === 'openai'
            ? $this->openai($model, $system, $messages)
            : $this->anthropic($model, $system, $messages);
    }

    private function anthropic(string $model, string $system, array $messages): array
    {
        $key = (string) config('services.anthropic.key');
        if ($key === '') {
            throw new RuntimeException('Anthropic: API key no configurada.');
        }

        $res = Http::withHeaders([
                'x-api-key' => $key,
                'anthropic-version' => '2023-06-01',
                'content-type' => 'application/json',
            ])
            ->timeout(60)
            ->retry(2, 1500, fn ($e) => $this->shouldRetry($e), throw: false)
            ->post('https://api.anthropic.com/v1/messages', [
                'model' => $model,
                'max_tokens' => 1000,
                'system' => $system . " Entrega siempre tu respuesta con la herramienta '" . DoctorAiText::TOOL . "'.",
                'messages' => $messages,
                'tools' => [[
                    'name' => DoctorAiText::TOOL,
                    'description' => 'Respuesta al médico y señal de si la pregunta es de medicina clínica.',
                    'input_schema' => DoctorAiText::schema(),
                ]],
            ]);

        if ($res->failed()) {
            throw new RuntimeException("Anthropic HTTP {$res->status()}: " . mb_substr((string) $res->body(), 0, 300));
        }

        $content = collect($res->json('content', []));
        $block = $content->firstWhere('type', 'tool_use');
        $data = (array) ($block['input'] ?? []);

        // Sin herramienta: el modelo respondió en texto (JSON o texto plano); se aprovecha igual.
        if ($data === []) {
            $text = trim((string) $content->where('type', 'text')->pluck('text')->implode("\n"));
            $json = json_decode((string) preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $text), true);
            $data = is_array($json) && isset($json['reply']) ? $json : ['reply' => $text];
        }

        return $this->result($data, $model, (int) $res->json('usage.input_tokens', 0), (int) $res->json('usage.output_tokens', 0));
    }

    private function openai(string $model, string $system, array $messages): array
    {
        $key = (string) config('services.openai.key');
        if ($key === '') {
            throw new RuntimeException('OpenAI: API key no configurada.');
        }

        $format = "\n\nResponde SOLO con un objeto JSON con las claves: reply (string), off_topic (boolean).";

        $res = Http::withToken($key)
            ->timeout(60)
            ->retry(2, 1500, fn ($e) => $this->shouldRetry($e), throw: false)
            ->post('https://api.openai.com/v1/chat/completions', [
                'model' => $model,
                'max_completion_tokens' => 1000,
                'response_format' => ['type' => 'json_object'],
                'messages' => array_merge([['role' => 'system', 'content' => $system . $format]], $messages),
            ]);

        if ($res->failed()) {
            throw new RuntimeException("OpenAI HTTP {$res->status()}: " . mb_substr((string) $res->body(), 0, 300));
        }

        $data = json_decode((string) $res->json('choices.0.message.content'), true);

        return $this->result(is_array($data) ? $data : [], $model, (int) $res->json('usage.prompt_tokens', 0), (int) $res->json('usage.completion_tokens', 0));
    }

    private function result(array $data, string $model, int $in, int $out): array
    {
        return DoctorAiText::normalize($data) + ['tokens_in' => $in, 'tokens_out' => $out, 'model' => $model];
    }

    private function shouldRetry(\Throwable $e): bool
    {
        if ($e instanceof RequestException) {
            $status = $e->response->status();

            return $status >= 500 || $status === 429;
        }

        return true; // errores de conexión
    }
}
