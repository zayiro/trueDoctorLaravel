<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Patient;
use App\Models\PatientAiReport;
use App\Services\PatientReport\PatientReportData;
use App\Services\PatientReport\PatientReportEligibility;
use App\Services\PatientReport\PatientReportGenerator;
use App\Services\PatientReport\PatientReportSettings;
use App\Services\PatientReport\PatientReportUsage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Genera el informe clínico con IA de un paciente. Corre en cola, aparte de todo lo demás. Es idempotente:
 * vuelve a comprobar el consentimiento y la huella al ejecutarse, y no repite si los datos no cambiaron.
 */
class GeneratePatientAiReport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $timeout = 90;

    public function __construct(public int $reportId, public bool $force = false)
    {
    }

    public function backoff(): array
    {
        return [45];
    }

    public function handle(): void
    {
        $row = PatientAiReport::find($this->reportId);
        if (! $row || $row->status !== 'pending') {
            return;
        }

        $lock = Cache::lock('patient-ai-report:' . $row->patient_id, 150);
        if (! $lock->get()) {
            return; // ya hay otro proceso con este paciente
        }

        try {
            $this->run($row);
        } finally {
            $lock->release();
        }
    }

    private function run(PatientAiReport $row): void
    {
        $patient = Patient::find($row->patient_id);

        // El consentimiento pudo retirarse (o el interruptor apagarse) mientras esperaba en la cola.
        if (! $patient || app(PatientReportEligibility::class)->gate($patient) !== null) {
            $row->delete();

            return;
        }

        $payload = PatientReportData::build($patient);
        $hash = PatientReportData::fingerprint($payload);

        $done = PatientAiReport::latestDoneFor($patient->id);
        if (! $this->force && $done && $done->source_hash === $hash) {
            $row->delete(); // nada cambió desde el último informe

            return;
        }

        $res = app(PatientReportGenerator::class)->generate($payload);

        $row->update([
            'status'       => 'done',
            'content'      => $res['data'],
            'provider'     => $res['provider'],
            'model'        => $res['model'],
            'tokens_in'    => $res['tokens_in'],
            'tokens_out'   => $res['tokens_out'],
            'cost_usd'     => $res['cost_usd'],
            'source_hash'  => $hash,
            'generated_at' => now(),
            'error'        => null,
        ]);

        PatientReportUsage::record($res); // costo sin datos del paciente: sobrevive al borrado de versiones

        $this->prune($patient->id);
    }

    /** Conserva solo las últimas versiones terminadas (y borra fallidos viejos): menos datos sensibles guardados. */
    private function prune(int $patientId): void
    {
        $keep = PatientReportSettings::keepVersions();
        $keepIds = PatientAiReport::where('patient_id', $patientId)->where('status', 'done')->orderByDesc('id')->limit($keep)->pluck('id');
        PatientAiReport::where('patient_id', $patientId)->where('status', 'done')->whereNotIn('id', $keepIds)->delete();
        PatientAiReport::where('patient_id', $patientId)->where('status', 'failed')->where('updated_at', '<', now()->subDays(7))->delete();
    }

    /** Agotados los intentos: se marca como fallido (el error no lleva datos del paciente). */
    public function failed(Throwable $e): void
    {
        try {
            PatientAiReport::where('id', $this->reportId)->where('status', 'pending')
                ->update(['status' => 'failed', 'error' => mb_substr(class_basename($e) . ': ' . $e->getMessage(), 0, 240)]);
        } catch (Throwable) {
            // nada más que hacer
        }

        Log::warning('patient_ai_report.failed', ['report_id' => $this->reportId, 'error' => class_basename($e)]);
    }
}
