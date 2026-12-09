<?php

declare(strict_types=1);

namespace App\Services\PatientReport;

use App\Models\Patient;
use App\Models\PatientAiReport;
use App\Models\PatientConsent;
use App\Services\Consents\ConsentService;
use App\Services\Patients\PatientProfileScore;

/**
 * ÚNICO lugar donde el paciente acepta, comparte y retira su informe con IA. Todo pasa por ConsentService
 * (queda en «Mis consentimientos» con fecha, versión, IP y navegador).
 */
class PatientReportConsent
{
    /** Versión del texto que ve el paciente al aceptar. Súbela cuando el abogado cambie el aviso. REVISAR CON ABOGADO. */
    public const TEXT_VERSION = '2026-12-09';

    /** Versión del texto del consentimiento APARTE para que la IA lea los archivos que el paciente marque. REVISAR CON ABOGADO. */
    public const TEXT_VERSION_FILES = '2026-12-09';

    public function accepted(Patient $patient): bool
    {
        return app(ConsentService::class)->has($patient, ConsentService::AI_REPORT);
    }

    public function sharing(Patient $patient): bool
    {
        return app(ConsentService::class)->has($patient, ConsentService::SHARE_REPORT_DOCTORS);
    }

    public function filesAccepted(Patient $patient): bool
    {
        return app(ConsentService::class)->has($patient, ConsentService::AI_REPORT_FILES);
    }

    /** Acepta que la IA lea los archivos que él marque. Exige haber aceptado el informe. 'ok' | 'no_report_consent'. */
    public function acceptFiles(Patient $patient): string
    {
        if (! $this->accepted($patient)) {
            return 'no_report_consent';
        }

        app(ConsentService::class)->record($patient, ConsentService::AI_REPORT_FILES, ['version' => self::TEXT_VERSION_FILES]);

        return 'ok';
    }

    /** Retira solo el permiso de leer archivos (el informe sigue con lo demás). */
    public function withdrawFiles(Patient $patient): void
    {
        $svc = app(ConsentService::class);
        PatientConsent::query()->active()->where('patient_id', $patient->id)->where('type', ConsentService::AI_REPORT_FILES)
            ->get()->each(fn (PatientConsent $c) => $svc->revoke($c));
    }

    /**
     * El paciente acepta generar su informe (y, si lo deja marcado, compartirlo con los médicos que lo atienden).
     * Exige que su perfil tenga la meta. Devuelve 'ok' o 'not_eligible'.
     */
    public function accept(Patient $patient, bool $share): string
    {
        if (! PatientProfileScore::for($patient)['eligible']) {
            return 'not_eligible';
        }

        app(ConsentService::class)->record($patient, ConsentService::AI_REPORT, ['version' => self::TEXT_VERSION]);
        $this->setSharing($patient, $share);
        app(PatientReportEligibility::class)->request($patient);

        return 'ok';
    }

    /** Compartir con los médicos que lo atienden: activar o apagar (apagar retira el consentimiento, queda la fecha). */
    public function setSharing(Patient $patient, bool $share): void
    {
        $svc = app(ConsentService::class);

        if ($share) {
            if ($this->accepted($patient)) {
                $svc->record($patient, ConsentService::SHARE_REPORT_DOCTORS, ['version' => self::TEXT_VERSION]);
            }

            return;
        }

        PatientConsent::query()->active()->where('patient_id', $patient->id)->where('type', ConsentService::SHARE_REPORT_DOCTORS)
            ->get()->each(fn (PatientConsent $c) => $svc->revoke($c));
    }

    /** El paciente retira su autorización: se apaga el compartir y se borran sus informes. */
    public function withdraw(Patient $patient): void
    {
        $svc = app(ConsentService::class);
        PatientConsent::query()->active()->where('patient_id', $patient->id)->where('type', ConsentService::AI_REPORT)
            ->get()->each(fn (PatientConsent $c) => $svc->revoke($c));
    }

    /**
     * Lo llama ConsentService::revoke() (por cualquier camino: esta pantalla o «Mis consentimientos»).
     * Al retirar el informe con IA: se retira también el compartir y se borran los informes guardados.
     */
    public static function onRevoked(PatientConsent $consent): void
    {
        if ($consent->type === ConsentService::AI_REPORT_FILES) {
            $stillFiles = PatientConsent::query()->active()->where('patient_id', $consent->patient_id)->where('type', ConsentService::AI_REPORT_FILES)->exists();
            if (! $stillFiles) {
                app(PatientAttachmentExtraction::class)->purgeAndReset((int) $consent->patient_id);
            }

            return;
        }

        if ($consent->type !== ConsentService::AI_REPORT) {
            return;
        }

        $stillActive = PatientConsent::query()->active()->where('patient_id', $consent->patient_id)->where('type', ConsentService::AI_REPORT)->exists();
        if ($stillActive) {
            return;
        }

        $svc = app(ConsentService::class);
        PatientConsent::query()->active()->where('patient_id', $consent->patient_id)->where('type', ConsentService::SHARE_REPORT_DOCTORS)
            ->get()->each(fn (PatientConsent $c) => $svc->revoke($c));

        // Sin informe no hay lectura de archivos: se retira ese permiso (que borra lo leído) y se borran los informes.
        PatientConsent::query()->active()->where('patient_id', $consent->patient_id)->where('type', ConsentService::AI_REPORT_FILES)
            ->get()->each(fn (PatientConsent $c) => $svc->revoke($c));
        app(PatientAttachmentExtraction::class)->purge((int) $consent->patient_id);

        PatientAiReport::where('patient_id', $consent->patient_id)->delete();
    }
}
