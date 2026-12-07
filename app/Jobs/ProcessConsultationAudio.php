<?php

namespace App\Jobs;

use App\Services\AI\TranscriptionManager;
use App\Services\AI\ConsultationScribe;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ProcessConsultationAudio implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries   = 1;

    /**
     * Peor caso: Deepgram 2 intentos × 120 s (≈242 s) + DeepSeek: una respuesta lenta con JSON malo (≤90 s) y luego
     * 2 intentos × 90 s (≈182 s) ≈ 514 s. config/queue.php (redis → retry_after) debe ser MAYOR que el timeout,
     * o la cola re-entrega el job mientras sigue corriendo.
     */
    public int $timeout = 540;

    private const FAILED_MESSAGE = 'No se pudo procesar el audio. Intenta nuevamente o ingresa la nota manualmente.';

    protected string $language = '';
    protected string $mode = '';
    protected ?string $countryCode = null;
    protected ?int $appointmentId = null;

    public function __construct(
        protected string $jobToken,
        protected string $tmpDisk,
        protected string $tmpPath,
        protected string $mimeType,
        protected int    $doctorId,
        protected int    $patientId,
        protected string $noteFormat = 'soap',
        string $language = '',
        string $mode = '',
        ?string $countryCode = null,
        ?int $appointmentId = null,
    ) {
        // Sin «promoción»: un trabajo que ya estaba en la cola antes de instalar se puede leer igual (valores por defecto).
        $this->language = $language;
        $this->mode = $mode;
        $this->countryCode = $countryCode;
        $this->appointmentId = $appointmentId;
    }

    public function handle(TranscriptionManager $transcription, ConsultationScribe $scribe): void
    {
        $usage = [];
        $status = 'failed_transcription';

        try {
            // ── 1. Transcribir audio con Deepgram ────────────────────────
            $this->put(['status' => 'transcribing']);

            $localPath  = Storage::disk($this->tmpDisk)->path($this->tmpPath);
            $opts = \App\Services\AI\ScribeOptions::make($this->language, $this->mode, $this->countryCode);
            $heard = $transcription->transcribe($localPath, $this->mimeType, $opts);
            $transcript = $heard->text;
            $usage['transcription'] = $heard->usage + ['provider' => $heard->provider, 'model' => $heard->model];

            // ── 2. Estructurar según el formato elegido por el médico ────
            $status = 'failed_structuring';
            $this->put(['status' => 'structuring']);

            // SOAP es un formato más: un solo camino para todos (ConsultationScribe + adaptador ScribeResult).
            $result = $scribe->run($transcript, $this->noteFormat, $opts);
            $status = 'ok';
            $this->put($result->toCache());

        } catch (\Throwable $e) {
            // Solo el tipo y el mensaje corto: nunca contenido de la consulta.
            Log::error("ProcessConsultationAudio falló [{$this->jobToken}]: " . class_basename($e) . ' - ' . mb_substr($e->getMessage(), 0, 200));

            $this->put(['status' => 'failed', 'error' => self::FAILED_MESSAGE]);

        } finally {
            // Se anota cuánto costó (también si falló a medias: lo transcrito ya se cobró). Nunca rompe el flujo.
            if ($status !== 'failed_transcription') {
                $usage['structuring'] = $scribe->usage();
            }
            \App\Services\AI\ScribeUsageLog::record([
                'job_token' => $this->jobToken, 'doctor_id' => $this->doctorId, 'appointment_id' => $this->appointmentId,
                'mode' => $this->mode, 'language' => $this->language, 'status' => $status,
                'transcription' => $usage['transcription'] ?? [], 'structuring' => $usage['structuring'] ?? [],
            ]);

            // Audio temporal: se borra siempre, haya éxito o falla
            $this->deleteAudio();
        }
    }

    /** La cola llama a esto si el proceso murió o se pasó de tiempo (handle() no alcanzó a capturarlo). */
    public function failed(\Throwable $e): void
    {
        Log::error("ProcessConsultationAudio no terminó [{$this->jobToken}]: " . class_basename($e) . ' - ' . mb_substr($e->getMessage(), 0, 200));

        $current = Cache::get($this->cacheKey());
        if (! is_array($current) || ($current['status'] ?? null) !== 'ready') {
            $this->put(['status' => 'failed', 'error' => self::FAILED_MESSAGE]);
        }
        $this->deleteAudio();
    }

    private function cacheKey(): string
    {
        return "ai_scribe:{$this->jobToken}";
    }

    /** Todo estado queda marcado con su dueño: el endpoint de estado solo se lo entrega al médico que subió el audio. */
    private function put(array $data): void
    {
        Cache::put($this->cacheKey(), $data + ['doctor_id' => $this->doctorId, 'patient_id' => $this->patientId], now()->addMinutes(15));
    }

    private function deleteAudio(): void
    {
        try {
            Storage::disk($this->tmpDisk)->delete($this->tmpPath);
        } catch (\Throwable) {
            // si no se pudo, lo recoge ai-scribe:purge-stale
        }
    }
}
