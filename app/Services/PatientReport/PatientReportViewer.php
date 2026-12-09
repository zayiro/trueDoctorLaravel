<?php

declare(strict_types=1);

namespace App\Services\PatientReport;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\PatientAiReport;
use App\Services\Consents\ConsentService;
use App\Services\Patients\PatientProfileScore;
use App\Services\Patients\PatientAccessLog;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * ÚNICO punto de lectura del informe con IA. Lo ve el propio paciente y, solo si el paciente lo autorizó y compartió,
 * el médico que tiene una cita confirmada o completada con él. Nadie más (ni administrador, ni clínica, ni otros médicos).
 */
final class PatientReportViewer
{
    /** Citas que dan derecho al médico a ver el informe. */
    public const DOCTOR_APPOINTMENT_STATUSES = ['confirmed', 'completed'];

    /** Acción con la que queda anotado en «Quién vio mi historia». */
    public const ACCESS_ACTION = 'partner.patients.ai-report';

    /**
     * Estado para el paciente. state: not_eligible | not_accepted | pending | failed | ready.
     *
     * @return array{state:string,eligible:bool,percent:int,threshold:int,accepted:bool,sharing:bool,data:?array,generated_at:mixed,updating:bool,can_refresh:bool}
     */
    public static function forPatient(Patient $patient, bool $withRefresh = true): array
    {
        $score = PatientProfileScore::for($patient);
        $consent = app(PatientReportConsent::class);
        $accepted = $consent->accepted($patient);

        $out = [
            'state' => 'not_eligible', 'eligible' => (bool) $score['eligible'], 'percent' => (int) $score['percent'], 'threshold' => (int) $score['threshold'],
            'accepted' => $accepted, 'sharing' => $accepted && $consent->sharing($patient),
            'data' => null, 'generated_at' => null, 'updating' => false, 'can_refresh' => false,
        ];

        if (! $accepted) {
            $out['state'] = $score['eligible'] ? 'not_accepted' : 'not_eligible';

            return $out;
        }

        $done = PatientAiReport::latestDoneFor($patient->id);
        $latest = PatientAiReport::where('patient_id', $patient->id)->orderByDesc('id')->first();
        $recentPending = $latest && $latest->status === 'pending' && $latest->created_at && $latest->created_at->gt(now()->subMinutes(PatientReportEligibility::PENDING_MINUTES));

        if ($done) {
            $out['state'] = 'ready';
            $out['data'] = $done->content;
            $out['generated_at'] = $done->generated_at;
            $out['updating'] = $recentPending && $latest->id > $done->id;
            $out['can_refresh'] = $withRefresh && ! $out['updating'] && app(PatientReportEligibility::class)->evaluate($patient, true)['ok'];

            return $out;
        }

        if (! $latest) {
            // Red de seguridad: aceptó pero por cualquier camino no quedó en cola; se pide una sola vez en unos minutos.
            $out['state'] = 'pending';
            if (Cache::add('patient-ai-report-request:' . $patient->id, 1, 120)) {
                try {
                    app(PatientReportEligibility::class)->request($patient);
                } catch (Throwable $e) {
                    Log::warning('patient_ai_report.dispatch_failed', ['patient_id' => $patient->id, 'error' => class_basename($e)]);
                    $out['state'] = 'failed';
                }
            }

            return $out;
        }

        $out['state'] = $recentPending ? 'pending' : 'failed'; // sin informe terminado: en proceso reciente, o fallido/atascado

        return $out;
    }

    /**
     * Estado para el médico, o null si no debe ver nada (no tiene cita, el paciente no lo autorizó o no lo compartió).
     *
     * @return array{state:string,data:?array,generated_at:mixed}|null
     */
    public static function forDoctor(Doctor $doctor, Patient $patient): ?array
    {
        $hasAppointment = Appointment::where('doctor_id', $doctor->id)->where('patient_id', $patient->id)
            ->whereIn('status', self::DOCTOR_APPOINTMENT_STATUSES)->exists();
        if (! $hasAppointment) {
            return null;
        }

        $consents = app(ConsentService::class);
        if (! $consents->has($patient, ConsentService::AI_REPORT) || ! $consents->has($patient, ConsentService::SHARE_REPORT_DOCTORS)) {
            return null;
        }

        $done = PatientAiReport::latestDoneFor($patient->id);
        if ($done) {
            PatientAccessLog::record((int) $patient->id, self::ACCESS_ACTION, (int) $doctor->id);

            return ['state' => 'ready', 'data' => $done->content, 'generated_at' => $done->generated_at];
        }

        $pending = PatientAiReport::where('patient_id', $patient->id)->where('status', 'pending')
            ->where('created_at', '>', now()->subMinutes(PatientReportEligibility::PENDING_MINUTES))->exists();

        return $pending ? ['state' => 'pending', 'data' => null, 'generated_at' => null] : null;
    }
}
