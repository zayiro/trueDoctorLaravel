<?php

declare(strict_types=1);

namespace App\Services\Countries;

use App\Models\Patient;

/** Deduce país, moneda y zona horaria de un médico, una clínica o un paciente. Nunca lanza. */
final class CountryResolver
{
    /** País de un médico/clínica (modelo, fila o arreglo): su country_code si es válido; si no, el indicativo de su teléfono; si no, Colombia. */
    public static function isoFor(mixed $owner): string
    {
        $code = CountryCatalog::normalizeIso(self::attr($owner, 'country_code'));
        if ($code !== null) {
            return $code;
        }

        return CountryCatalog::isoFromPhone(self::attr($owner, 'phone'));
    }

    public static function currencyFor(mixed $owner): string
    {
        return CountryCatalog::currency(self::isoFor($owner));
    }

    public static function timezoneFor(mixed $owner): string
    {
        return CountryCatalog::timezone(self::isoFor($owner));
    }

    /** Completa patients.country_code antes de guardar: respeta el que venga; si no, lo deduce del teléfono. */
    public static function fillPatient(Patient $patient): void
    {
        try {
            $given = CountryCatalog::normalizeIso((string) $patient->country_code);
            $patient->country_code = $given ?? CountryCatalog::isoFromPhone((string) $patient->phone);
        } catch (\Throwable) {
            $patient->country_code = CountryCatalog::DEFAULT_ISO;
        }
    }

    private static function attr(mixed $owner, string $key): ?string
    {
        try {
            $v = is_array($owner) ? ($owner[$key] ?? null) : (is_object($owner) ? ($owner->{$key} ?? null) : null);

            return $v === null ? null : (string) $v;
        } catch (\Throwable) {
            return null;
        }
    }
}
