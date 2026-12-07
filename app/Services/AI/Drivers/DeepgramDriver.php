<?php

namespace App\Services\AI\Drivers;

use App\Services\AI\Contracts\AITranscriptionDriver;
use GuzzleHttp\Psr7\Utils;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class DeepgramDriver implements AITranscriptionDriver, \App\Services\AI\Contracts\ReportsUsage
{
    /** Intentos totales (1 + 1 reintento). Con timeout 120 s el peor caso es ~242 s: cabe en el job (540 s). */
    private const ATTEMPTS = 2;

    /** Consumo de la última llamada (segundos de audio que cuenta Deepgram y si separó voces). */
    private array $usage = [];

    public function __construct(
        protected string $apiKey,
        protected string $model = 'nova-2-medical',
        protected string $language = 'es',
        protected int $timeout = 120,
        protected int $retryDelayMs = 2000,
        protected bool $speakerLabels = true,
    ) {}

    public function name(): string
    {
        return 'deepgram';
    }

    public function transcribe(string $audioPath, string $mimeType): string
    {
        $this->usage = [];

        if (empty($this->apiKey)) {
            throw new \RuntimeException('Deepgram: API key no configurada.');
        }

        if (! file_exists($audioPath)) {
            throw new \RuntimeException('Deepgram: archivo de audio no encontrado en ' . $audioPath);
        }

        $query = http_build_query([
            'model' => $this->model,
            'language' => $this->language,
            'diarize' => $this->speakerLabels ? 'true' : 'false',
            'smart_format' => 'true',
            'punctuate' => 'true',
        ]);

        $response = null;

        for ($attempt = 1; $attempt <= self::ATTEMPTS; $attempt++) {
            // El audio viaja por stream (no se carga entero en memoria) y se abre de nuevo en cada intento.
            $handle = fopen($audioPath, 'rb');
            if ($handle === false) {
                throw new \RuntimeException('Deepgram: no se pudo abrir el audio.');
            }

            $response = null;
            try {
                $response = Http::withHeaders(['Authorization' => 'Token ' . $this->apiKey])
                    ->timeout($this->timeout)
                    ->withBody(Utils::streamFor($handle), $mimeType)
                    ->post("https://api.deepgram.com/v1/listen?{$query}");
            } catch (ConnectionException $e) {
                Log::warning("Deepgram driver: sin conexión en el intento {$attempt}.");
            }
            // El recurso lo cierra el propio stream al liberarse; cerrarlo a mano aquí rompería quien lea la petición después.

            if ($response !== null && ! $this->shouldRetry($response->status())) {
                break;
            }

            if ($attempt < self::ATTEMPTS && $this->retryDelayMs > 0) {
                usleep($this->retryDelayMs * 1000);
            }
        }

        if ($response === null) {
            throw new \RuntimeException('Deepgram: no hubo conexión.');
        }

        if ($response->failed()) {
            Log::error("Deepgram driver: HTTP {$response->status()} - " . $this->brief($response->body()));
            throw new \RuntimeException("Deepgram API falló: HTTP {$response->status()}");
        }

        // Lo que cuenta Deepgram es la duración del audio: es lo que se cobra, haya o no texto.
        $this->usage = ['audio_seconds' => (float) $response->json('metadata.duration'), 'diarized' => $this->speakerLabels];

        $transcript = $response->json('results.channels.0.alternatives.0.transcript');

        // Consulta: si Deepgram separó voces, se usa el texto con «Speaker N:» al inicio de cada intervención; si no, el texto plano.
        if ($this->speakerLabels) {
            $labeled = $response->json('results.channels.0.alternatives.0.paragraphs.transcript');
            if (is_string($labeled) && preg_match('/Speaker \d+:/', $labeled)) {
                $transcript = trim($labeled);
            }
        }

        if (empty($transcript)) {
            Log::error('Deepgram driver: transcripción vacía. ' . $this->brief($response->body()));
            throw new \RuntimeException('Deepgram devolvió una transcripción vacía.');
        }

        return $transcript;
    }

    public function lastUsage(): array
    {
        return $this->usage;
    }

    /** Reintentar solo errores del servidor (5xx) y límite de uso (429); un 4xx (llave mala, audio inválido) no mejora. */
    protected function shouldRetry(int $status): bool
    {
        return $status >= 500 || $status === 429;
    }

    /** Cuerpo de respuesta recortado para el log: nunca guardamos más de 300 caracteres. */
    private function brief(string $body): string
    {
        return mb_substr(trim((string) preg_replace('/\s+/', ' ', $body)), 0, 300);
    }
}
