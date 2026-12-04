<?php

declare(strict_types=1);

namespace App\Services\Countries;

use App\Models\Appointment;
use App\Models\Patient;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Foto del momento de la reserva: moneda del precio pactado, país de atención, país del paciente y zona horaria.
 * Se llama desde Appointment::creating. Solo completa lo que venga vacío y NUNCA rompe la creación de la cita.
 */
final class AppointmentContext
{
    public static function fill(Appointment $a): void
    {
        try {
            self::apply($a);
        } catch (\Throwable $e) {
            Log::warning('AppointmentContext: no se pudo deducir país/moneda/zona; se usan los valores por defecto', ['error' => $e->getMessage()]);
            self::defaults($a);
        }
    }

    private static function apply(Appointment $a): void
    {
        $clinicId = $a->clinic_id ? (int) $a->clinic_id : 0;
        $doctorId = $a->doctor_id ? (int) $a->doctor_id : 0;
        $ownerId  = $clinicId ?: $doctorId;

        $owner    = $ownerId ? DB::table($clinicId ? 'clinics' : 'doctors')->where('id', $ownerId)->first(['country_code', 'phone']) : null;
        $settings = $ownerId ? DB::table($clinicId ? 'clinic_settings' : 'doctor_settings')->where($clinicId ? 'clinic_id' : 'doctor_id', $ownerId)->first(['currency', 'timezone']) : null;

        $iso = $owner ? CountryResolver::isoFor($owner) : CountryCatalog::DEFAULT_ISO;

        if (blank($a->getAttribute('provider_country'))) {
            $a->provider_country = $iso;
        }
        if (blank($a->getAttribute('currency'))) {
            $a->currency = self::validCurrency($settings->currency ?? null) ?? CountryCatalog::currency($iso);
        }
        if (blank($a->getAttribute('timezone'))) {
            $a->timezone = self::validTimezone($settings->timezone ?? null) ?? CountryCatalog::timezone($iso);
        }
        if (blank($a->getAttribute('patient_country'))) {
            $a->patient_country = self::patientIso((int) $a->patient_id);
        }
    }

    private static function patientIso(int $patientId): string
    {
        if ($patientId <= 0) {
            return CountryCatalog::DEFAULT_ISO;
        }
        $stored = CountryCatalog::normalizeIso((string) DB::table('patients')->where('id', $patientId)->value('country_code'));
        if ($stored !== null) {
            return $stored;
        }
        $patient = Patient::query()->find($patientId);

        return $patient ? CountryCatalog::isoFromPhone((string) $patient->phone) : CountryCatalog::DEFAULT_ISO;
    }

    private static function defaults(Appointment $a): void
    {
        foreach (['provider_country' => CountryCatalog::DEFAULT_ISO, 'patient_country' => CountryCatalog::DEFAULT_ISO,
                  'currency' => CountryCatalog::DEFAULT_CURRENCY, 'timezone' => CountryCatalog::DEFAULT_TIMEZONE] as $k => $v) {
            if (blank($a->getAttribute($k))) {
                $a->{$k} = $v;
            }
        }
    }

    private static function validCurrency(?string $c): ?string
    {
        $c = strtoupper(trim((string) $c));

        return preg_match('/^[A-Z]{3}$/', $c) === 1 ? $c : null;
    }

    private static function validTimezone(?string $tz): ?string
    {
        $tz = trim((string) $tz);

        return $tz !== '' && in_array($tz, \DateTimeZone::listIdentifiers(), true) ? $tz : null;
    }
}
