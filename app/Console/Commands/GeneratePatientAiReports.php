<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Patient;
use App\Models\PatientConsent;
use App\Services\Consents\ConsentService;
use App\Services\PatientReport\PatientReportEligibility;
use App\Services\PatientReport\PatientReportSettings;
use Illuminate\Console\Command;

/**
 * Revisa a los pacientes que aceptaron el informe con IA y pone en cola el de quienes lo necesitan
 * (primero o porque cambió su historia clínica y ya pasó el mínimo de días). Con tope por corrida.
 */
class GeneratePatientAiReports extends Command
{
    protected $signature = 'patients:ai-reports {--dry-run : Solo cuenta a cuántos les tocaría, sin generar nada}';
    protected $description = 'Genera o actualiza el informe clínico con IA de los pacientes que lo aceptaron';

    public function handle(PatientReportEligibility $eligibility): int
    {
        $dry = (bool) $this->option('dry-run');
        $cap = PatientReportSettings::perRun();
        $due = 0;
        $queued = 0;

        $ids = PatientConsent::query()->active()->where('type', ConsentService::AI_REPORT)->distinct()->pluck('patient_id');

        foreach (Patient::whereIn('id', $ids)->orderBy('id')->cursor() as $patient) {
            if ($queued >= $cap) {
                break;
            }
            if (! $eligibility->evaluate($patient)['ok']) {
                continue;
            }
            $due++;
            if (! $dry && $eligibility->request($patient)) {
                $queued++;
            }
            if ($dry) {
                $queued++; // en el ensayo también se respeta el tope por corrida
            }
        }

        $this->info($dry
            ? "Informes IA — Se pondrían en cola: {$due} (tope por corrida: {$cap}). No se generó nada."
            : "Informes IA — En cola: {$queued} (tope por corrida: {$cap}).");

        return self::SUCCESS;
    }
}
