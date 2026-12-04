<?php

declare(strict_types=1);

namespace App\Support;

use App\Services\Countries\CountryCatalog;
use App\Services\Countries\CountryResolver;

/**
 * latam-fase4a: país de un profesional (médico o clínica) y lo que de eso se deduce.
 *
 *  - Cómo se verifica: countries.professional_verification ('rethus' = Colombia; cualquier otro valor o vacío = revisión manual
 *    de documentos por el equipo).
 *  - Si su país ya está abierto para profesionales: countries.accepts_professionals.
 *  - Si dos perfiles son del mismo país (regla: una clínica solo se asocia con médicos de su país).
 *
 * El país sale siempre de CountryResolver (country_code; si falta, el indicativo del teléfono; si no, Colombia), nunca del
 * campo crudo: doctors.country_code mezcla null y «co». Solo lectura, nunca lanza.
 */
final class ProfessionalCountry
{
    /** Código de país (CO, PA...) de un médico o clínica (modelo, fila o arreglo). */
    public static function iso(mixed $owner): string
    {
        try {
            return CountryResolver::isoFor($owner);
        } catch (\Throwable) {
            return CountryCatalog::DEFAULT_ISO;
        }
    }

    public static function same(mixed $a, mixed $b): bool
    {
        return self::iso($a) === self::iso($b);
    }

    /** 'rethus' (Colombia) o 'manual' (revisión de documentos por el equipo). */
    public static function method(mixed $owner): string
    {
        try {
            $c = CountryCatalog::find(self::iso($owner));

            return (string) ($c['professional_verification'] ?? '') === 'rethus' ? 'rethus' : 'manual';
        } catch (\Throwable) {
            return 'manual';
        }
    }

    public static function usesRethus(mixed $owner): bool
    {
        return self::method($owner) === 'rethus';
    }

    public static function methodLabel(mixed $owner): string
    {
        return self::usesRethus($owner) ? 'ReTHUS + documentos' : 'revisión manual de documentos';
    }

    /** ¿Su país está abierto para profesionales? Un país que no está en el catálogo no lo está. */
    public static function acceptsProfessionals(mixed $owner): bool
    {
        try {
            $c = CountryCatalog::find(self::iso($owner));

            return $c !== null && ! empty($c['accepts_professionals']);
        } catch (\Throwable) {
            return false;
        }
    }

    public static function countryName(mixed $owner): string
    {
        try {
            $iso = self::iso($owner);

            return (string) (CountryCatalog::find($iso)['name'] ?? $iso);
        } catch (\Throwable) {
            return 'Colombia';
        }
    }
}
