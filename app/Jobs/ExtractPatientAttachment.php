<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Patient;
use App\Models\PatientAttachmentExtract;
use App\Services\Exams\ExamAnalyzer;
use App\Services\PatientReport\PatientAttachmentExtraction;
use App\Services\PatientReport\PatientReportEligibility;
use App\Services\PatientReport\PatientReportSettings;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Lee UNA vez un archivo adjunto del paciente (el que él marcó, con su consentimiento aparte) y guarda el resultado cifrado.
 * Vuelve a comprobar todo al ejecutarse: el consentimiento o la marca pudieron cambiar mientras esperaba en la cola.
 */
class ExtractPatientAttachment implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $timeout = 240;

    public function __construct(public int $attachmentId)
    {
    }

    public function backoff(): array
    {
        return [60];
    }

    public function handle(): void
    {
        $lock = Cache::lock('patient-attachment-extract:' . $this->attachmentId, 300);
        if (! $lock->get()) {
            return;
        }

        try {
            $this->run();
        } finally {
            $lock->release();
        }
    }

    private function run(): void
    {
        $extract = PatientAttachmentExtract::where('attachment_id', $this->attachmentId)->first();
        if (! $extract || $extract->status !== 'pending') {
            return;
        }

        $att = DB::table('patient_history_attachments')->where('id', $this->attachmentId)->first();
        $patient = $att ? Patient::find($att->patient_id) : null;
        $svc = app(PatientAttachmentExtraction::class);

        if (! $att || ! $patient || ! $att->ai_report_included || ! PatientReportSettings::enabled() || ! $svc->consented($patient)) {
            $extract->delete();

            return;
        }

        $res = app(ExamAnalyzer::class)->analyze(
            [(string) $att->file_path], ExamAnalyzer::DOCUMENT_TYPE, '', '', 'es', null, 'Archivo adjunto', PatientReportSettings::filesMaxImages(),
        );

        if (($res['status'] ?? '') !== ExamAnalyzer::STATUS_OK) {
            $extract->update(['status' => 'failed', 'error' => 'No se pudo leer el archivo (' . ($res['status'] ?? 'error') . ')']);

            return;
        }

        // El consentimiento pudo retirarse mientras la IA leía: no se guarda nada.
        if (! $svc->consented($patient) || ! DB::table('patient_history_attachments')->where('id', $this->attachmentId)->where('ai_report_included', 1)->exists()) {
            $extract->delete();

            return;
        }

        $extract->update([
            'status'       => 'done',
            'content'      => PatientAttachmentExtraction::normalize((array) $res['result']),
            'provider'     => (string) ($res['provider'] ?? ''),
            'model'        => (string) ($res['model'] ?? ''),
            'error'        => null,
            'generated_at' => now(),
        ]);

        app(PatientReportEligibility::class)->request($patient, true);
    }

    /** Agotados los intentos: se marca fallido (el mensaje no lleva datos del paciente). */
    public function failed(Throwable $e): void
    {
        try {
            PatientAttachmentExtract::where('attachment_id', $this->attachmentId)->where('status', 'pending')
                ->update(['status' => 'failed', 'error' => mb_substr(class_basename($e), 0, 240)]);
        } catch (Throwable) {
            // nada más que hacer
        }

        Log::warning('patient_attachment_extract.failed', ['attachment_id' => $this->attachmentId, 'error' => class_basename($e)]);
    }
}
