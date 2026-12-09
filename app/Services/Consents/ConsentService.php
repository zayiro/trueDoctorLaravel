<?php

namespace App\Services\Consents;

use App\Models\Patient;
use App\Models\PatientConsent;
use App\Support\TermsAcceptance;

/**
 * Registro y consulta de consentimientos específicos del paciente.
 * Un consentimiento retirado no se borra: queda con revoked_at (es la prueba de que se dio y de cuándo se retiró).
 */
class ConsentService
{
    public const TELEMEDICINE   = 'telemedicine';
    public const RECORDING_AI   = 'recording_ai';
    public const SENSITIVE_DATA = 'sensitive_data';
    public const AI_REPORT      = 'ai_report';
    public const SHARE_REPORT_DOCTORS = 'share_report_doctors';
    public const AI_REPORT_FILES = 'ai_report_files';

    public const GRANTED_PATIENT = 'patient';
    public const GRANTED_DOCTOR  = 'doctor_attested';
    public const GRANTED_SYSTEM  = 'system';

    /** Textos para el paciente. REVISAR CON ABOGADO. */
    public const TYPES = [
        self::TELEMEDICINE   => 'Atención por teleconsulta',
        self::RECORDING_AI   => 'Grabación de la consulta y transcripción con IA',
        self::SENSITIVE_DATA => 'Tratamiento de datos sensibles de salud',
        self::AI_REPORT      => 'Informe clínico generado con inteligencia artificial',
        self::SHARE_REPORT_DOCTORS => 'Compartir mi informe con IA con los médicos que me atienden',
        self::AI_REPORT_FILES => 'Que la IA lea los archivos de mis Registros Clínicos que yo marque para mi informe',
    ];

    public const GRANTED_LABELS = [
        self::GRANTED_PATIENT => 'Lo diste tú en la plataforma',
        self::GRANTED_DOCTOR  => 'Confirmado por tu profesional (lo aceptaste de palabra)',
        self::GRANTED_SYSTEM  => 'Registro anterior',
    ];

    public static function label(?string $type): string
    {
        return self::TYPES[$type ?? ''] ?? (string) $type;
    }

    public static function grantedLabel(?string $by): string
    {
        return self::GRANTED_LABELS[$by ?? ''] ?? '—';
    }

    private static function patientId($patient): int
    {
        return $patient instanceof Patient ? (int) $patient->id : (int) $patient;
    }

    /** ¿Hay un consentimiento vigente de ese tipo? Si se da la cita, vale el de esa cita o uno general (sin cita). */
    public function has($patient, string $type, ?int $appointmentId = null, ?string $scope = null): bool
    {
        $q = PatientConsent::query()->active()
            ->where('patient_id', self::patientId($patient))
            ->where('type', $type);
        if ($appointmentId !== null) {
            $q->where(fn ($w) => $w->where('appointment_id', $appointmentId)->orWhereNull('appointment_id'));
        }

        if ($scope === 'consultation') {
            // Las confirmaciones anteriores (sin alcance) eran de consulta: siguen valiendo. El dictado acepta cualquiera.
            $q->where(fn ($w) => $w->where('scope', 'consultation')->orWhereNull('scope'));
        }

        return $q->exists();
    }

    /**
     * Registra un consentimiento. Si ya hay uno vigente igual (mismo tipo y cita), devuelve ese y no duplica.
     *
     * @param array{doctor_id?:int|null, appointment_id?:int|null, granted_by?:string, version?:string, file_path?:string|null, ip?:string|null, user_agent?:string|null} $o
     */
    public function record($patient, string $type, array $o = []): PatientConsent
    {
        $pid = self::patientId($patient);
        $appt = $o['appointment_id'] ?? null;
        $scope = isset($o['scope']) && is_string($o['scope']) ? $o['scope'] : null;

        $exists = PatientConsent::query()->active()->where('patient_id', $pid)->where('type', $type)
            ->when($appt === null, fn ($q) => $q->whereNull('appointment_id'), fn ($q) => $q->where('appointment_id', $appt))
            ->when($scope === 'consultation', fn ($q) => $q->where(fn ($w) => $w->where('scope', 'consultation')->orWhereNull('scope')), fn ($q) => $q->when($scope !== null, fn ($w) => $w->where('scope', $scope)))
            ->first();
        if ($exists) {
            return $exists;
        }

        $req = app()->bound('request') ? request() : null;

        $consent = PatientConsent::create([
            'patient_id'     => $pid,
            'doctor_id'      => $o['doctor_id'] ?? null,
            'appointment_id' => $appt,
            'type'           => $type,
            'signed_at'      => now(),
            'file_path'      => $o['file_path'] ?? null,
            'ip_address'     => $o['ip'] ?? $req?->ip(),
            'user_agent'     => mb_substr((string) ($o['user_agent'] ?? $req?->userAgent() ?? ''), 0, 255) ?: null,
            'version'        => $o['version'] ?? TermsAcceptance::VERSION,
            'granted_by'     => $o['granted_by'] ?? self::GRANTED_PATIENT,
        ]);
        if ($scope !== null) {
            $consent->forceFill(['scope' => $scope])->save();
        }

        return $consent;
    }

    /** Retira el consentimiento (queda guardado con la fecha de retiro). */
    public function revoke(PatientConsent $consent): PatientConsent
    {
        if ($consent->revoked_at === null) {
            $consent->forceFill(['revoked_at' => now()])->save();
            \App\Services\PatientReport\PatientReportConsent::onRevoked($consent);
        }

        return $consent;
    }
}
