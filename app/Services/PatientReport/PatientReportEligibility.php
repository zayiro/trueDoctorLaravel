<?php

declare(strict_types=1);

namespace App\Services\PatientReport;

use App\Jobs\GeneratePatientAiReport;
use App\Models\Patient;
use App\Models\PatientAiReport;
use App\Services\Consents\ConsentService;
use App\Services\Patients\PatientProfileScore;

/**
 * ÚNICA fuente de las reglas de «¿toca generar el informe de este paciente?» y de quién lo pone en cola.
 * Razones: disabled, no_consent, inactive, profile_incomplete, pending, retry_later, first, unchanged,
 * refresh_limit, forced, too_soon, changed.
 */
class PatientReportEligibility
{
    /** Minutos tras los cuales un informe «en proceso» se considera atascado. */
    public const PENDING_MINUTES = 15;

    /** Horas de espera antes de reintentar tras un fallo. */
    public const RETRY_HOURS = 6;

    /** Reglas que no dependen de los datos: interruptor, consentimiento, paciente activo y perfil con la meta. Null = permitido. */
    public function gate(Patient $patient): ?string
    {
        if (! PatientReportSettings::enabled()) {
            return 'disabled';
        }
        if (! app(ConsentService::class)->has($patient, ConsentService::AI_REPORT)) {
            return 'no_consent';
        }
        if (! $patient->active) {
            return 'inactive';
        }
        if (! PatientProfileScore::for($patient)['eligible']) {
            return 'profile_incomplete';
        }

        return null;
    }

    /**
     * @param bool $force «actualizar ahora» pedido por el paciente: salta el mínimo de días (no el de horas entre pedidos) y la espera tras un fallo.
     * @return array{ok: bool, reason: string}
     */
    public function evaluate(Patient $patient, bool $force = false): array
    {
        if ($reason = $this->gate($patient)) {
            return ['ok' => false, 'reason' => $reason];
        }

        $latest = PatientAiReport::where('patient_id', $patient->id)->orderByDesc('id')->first();

        if ($latest && $latest->status === 'pending' && $latest->created_at && $latest->created_at->gt(now()->subMinutes(self::PENDING_MINUTES))) {
            return ['ok' => false, 'reason' => 'pending'];
        }
        if (! $force && $latest && $latest->status === 'failed' && $latest->updated_at && $latest->updated_at->gt(now()->subHours(self::RETRY_HOURS))) {
            return ['ok' => false, 'reason' => 'retry_later'];
        }

        $done = PatientAiReport::latestDoneFor($patient->id);
        if (! $done) {
            return ['ok' => true, 'reason' => 'first'];
        }
        if (PatientReportData::fingerprint(PatientReportData::build($patient)) === $done->source_hash) {
            return ['ok' => false, 'reason' => 'unchanged'];
        }
        if ($force) {
            if ($done->generated_at && $done->generated_at->gt(now()->subHours(PatientReportSettings::refreshHours()))) {
                return ['ok' => false, 'reason' => 'refresh_limit'];
            }

            return ['ok' => true, 'reason' => 'forced'];
        }
        if ($done->generated_at && $done->generated_at->gt(now()->subDays(PatientReportSettings::minDays()))) {
            return ['ok' => false, 'reason' => 'too_soon'];
        }

        return ['ok' => true, 'reason' => 'changed'];
    }

    /** Si toca, deja un informe «en proceso» y pone en cola el trabajo. Devuelve esa fila, o null si no tocaba. */
    public function request(Patient $patient, bool $force = false): ?PatientAiReport
    {
        if (! $this->evaluate($patient, $force)['ok']) {
            return null;
        }

        // Los «en proceso» atascados (más de PENDING_MINUTES) se cierran como fallidos para no acumularlos.
        PatientAiReport::where('patient_id', $patient->id)->where('status', 'pending')
            ->update(['status' => 'failed', 'error' => 'Sin respuesta a tiempo']);

        $row = PatientAiReport::create(['patient_id' => $patient->id, 'status' => 'pending']);
        GeneratePatientAiReport::dispatch($row->id, $force);

        return $row;
    }
}
