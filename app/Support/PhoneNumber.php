<?php

declare(strict_types=1);

namespace App\Support;

use App\Services\Countries\CountryCatalog;

/**
 * latam-fase3c: teléfonos y documentos por país. Nunca lanza: ante cualquier duda devuelve null / el valor de siempre.
 *
 * Regla de oro: para Colombia todo da EXACTAMENTE lo que daba SmsService hasta hoy
 * (móvil 3XXXXXXXXX, con o sin +57 / 57). Los demás países se aceptan solo con indicativo explícito
 * (+507..., 00507...) y un largo razonable (6 a 12 dígitos nacionales); no se adivina el país de un número pelado.
 * Los largos exactos por país (p. ej. Panamá = 8) pueden afinarse después sin tocar a Colombia.
 */
final class PhoneNumber
{
    public const DEFAULT_PREFIX = '+57';

    private const NATIONAL_MIN = 6;
    private const NATIONAL_MAX = 12;

    /** Número en formato internacional (+57300..., +5076...), o null si no es válido. */
    public static function e164(?string $raw): ?string
    {
        return self::parse($raw)['e164'] ?? null;
    }

    /** @return array{e164:string,iso:string,prefix:string,national:string}|null */
    public static function parse(?string $raw): ?array
    {
        try {
            $s = str_replace([' ', '-', '(', ')'], '', (string) $raw);

            if ($s === '') {
                return null;
            }

            // 1) Colombia, igual que siempre.
            if (preg_match('/^(\+57|57)?3\d{9}$/', $s) === 1) {
                $national = (string) preg_replace('/^(\+57|57)/', '', $s);

                return ['e164' => '+57' . $national, 'iso' => 'CO', 'prefix' => '+57', 'national' => $national];
            }

            // 2) Otros países: solo con indicativo explícito.
            if (str_starts_with($s, '00')) {
                $s = '+' . substr($s, 2);
            }
            if ($s === '' || $s[0] !== '+') {
                return null;
            }

            $row = CountryCatalog::byPhone($s);
            if ($row === null || ($row['iso2'] ?? '') === 'CO') {
                return null; // país desconocido, o un número colombiano que no es móvil (como hasta hoy)
            }

            $prefix   = (string) $row['phone_prefix'];
            $national = substr($s, strlen($prefix));

            if (preg_match('/^\d+$/', $national) !== 1) {
                return null;
            }

            $national = (string) preg_replace('/^0/', '', $national); // cero de marcación nacional (p. ej. 0412 en Venezuela)

            if (! self::validNational($prefix, $national)) {
                return null;
            }

            return ['e164' => $prefix . $national, 'iso' => (string) $row['iso2'], 'prefix' => $prefix, 'national' => $national];
        } catch (\Throwable) {
            return null;
        }
    }

    /** ¿El número nacional (solo dígitos, sin indicativo) es plausible para ese indicativo? */
    public static function validNational(string $prefix, string $digits): bool
    {
        if ($prefix === self::DEFAULT_PREFIX) {
            return preg_match('/^3\d{9}$/', $digits) === 1;
        }

        return preg_match('/^[1-9]\d{' . (self::NATIONAL_MIN - 1) . ',' . (self::NATIONAL_MAX - 1) . '}$/', $digits) === 1;
    }

    /** @return array{0:int,1:int} largo mínimo y máximo del número nacional para ese indicativo (para el formulario). */
    public static function lengthRange(string $prefix): array
    {
        return $prefix === self::DEFAULT_PREFIX ? [10, 10] : [self::NATIONAL_MIN, self::NATIONAL_MAX];
    }

    /** Sin indicativo, o +57: se aplican las reglas colombianas de siempre. */
    public static function isColombian(?string $prefix): bool
    {
        $p = trim((string) $prefix);

        return $p === '' || $p === self::DEFAULT_PREFIX;
    }

    /**
     * Indicativos que acepta el formulario de pacientes, desde la tabla countries (los países que aceptan pacientes).
     * Colombia siempre primero y siempre presente.
     *
     * @return string[]
     */
    public static function patientPrefixes(): array
    {
        try {
            $out = [self::DEFAULT_PREFIX];
            foreach (CountryCatalog::all() as $row) {
                $p = (string) ($row['phone_prefix'] ?? '');
                if ($p !== '' && $p[0] === '+' && ! empty($row['accepts_patients']) && ! in_array($p, $out, true)) {
                    $out[] = $p;
                }
            }

            return $out;
        } catch (\Throwable) {
            return [self::DEFAULT_PREFIX];
        }
    }

    /** @return array<int, array{prefix:string,iso:string,flag:string,name:string,min:int,max:int}> opciones del selector de indicativo. */
    public static function selectOptions(): array
    {
        $rows = [];
        try {
            foreach (CountryCatalog::all() as $row) {
                $rows[(string) ($row['phone_prefix'] ?? '')] ??= $row;
            }
        } catch (\Throwable) {
            // sigue con lo que haya
        }

        $out = [];
        foreach (self::patientPrefixes() as $prefix) {
            $row = $rows[$prefix] ?? null;
            $iso = (string) ($row['iso2'] ?? ($prefix === self::DEFAULT_PREFIX ? 'CO' : ''));
            [$min, $max] = self::lengthRange($prefix);
            $out[] = [
                'prefix' => $prefix,
                'iso'    => $iso,
                'flag'   => self::flag($iso),
                'name'   => (string) ($row['name'] ?? ($prefix === self::DEFAULT_PREFIX ? 'Colombia' : $prefix)),
                'min'    => $min,
                'max'    => $max,
            ];
        }

        return $out;
    }

    /** Bandera (emoji) de un código de país de dos letras; '' si no lo es. */
    public static function flag(?string $iso): string
    {
        $iso = strtoupper(trim((string) $iso));
        if (preg_match('/^[A-Z]{2}$/', $iso) !== 1) {
            return '';
        }

        return mb_chr(0x1F1E6 + ord($iso[0]) - 65, 'UTF-8') . mb_chr(0x1F1E6 + ord($iso[1]) - 65, 'UTF-8');
    }

    /**
     * Documento tal como se guarda. Colombia: igual que siempre (solo se recortan los espacios).
     * Otro país: letras y números en mayúscula, sin puntos, guiones ni espacios (8-123-456 → 8123456).
     */
    public static function cleanDocument(?string $document, ?string $prefix = null): string
    {
        $d = trim((string) $document);

        if (self::isColombian($prefix)) {
            return $d;
        }

        return strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $d));
    }
}
