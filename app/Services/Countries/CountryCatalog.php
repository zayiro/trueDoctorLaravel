<?php

declare(strict_types=1);

namespace App\Services\Countries;

use App\Models\Country;
use Illuminate\Support\Facades\Cache;

/**
 * Catálogo de países (tabla countries) con caché. Nunca lanza: si la tabla no existe o falla,
 * responde con Colombia y Panamá incorporados, para que ninguna reserva ni registro se rompa.
 */
final class CountryCatalog
{
    public const DEFAULT_ISO      = 'CO';
    public const DEFAULT_CURRENCY = 'COP';
    public const DEFAULT_TIMEZONE = 'America/Bogota';

    private const CACHE_KEY = 'countries.catalog.v1';

    /** @return array<string, array<string, mixed>> indexado por código ISO (CO, PA...) */
    public static function all(): array
    {
        try {
            $rows = Cache::remember(self::CACHE_KEY, 3600, function () {
                return Country::query()->orderBy('sort')->orderBy('name')->get()
                    ->mapWithKeys(fn (Country $c) => [strtoupper((string) $c->iso2) => [
                        'iso2'                      => strtoupper((string) $c->iso2),
                        'name'                      => (string) $c->name,
                        'phone_prefix'              => (string) $c->phone_prefix,
                        'currency'                  => $c->currency ? strtoupper((string) $c->currency) : null,
                        'timezone'                  => $c->timezone ?: null,
                        'payment_provider'          => $c->payment_provider ?: null,
                        'professional_verification' => $c->professional_verification ?: null,
                        'accepts_professionals'     => (bool) $c->accepts_professionals,
                        'accepts_patients'          => (bool) $c->accepts_patients,
                    ]])->all();
            });

            return $rows ?: self::fallback();
        } catch (\Throwable) {
            return self::fallback();
        }
    }

    public static function flush(): void
    {
        try {
            Cache::forget(self::CACHE_KEY);
        } catch (\Throwable) {
            // sin caché disponible: no pasa nada
        }
    }

    /** Código de dos letras en mayúscula, o null si no lo es. */
    public static function normalizeIso(?string $iso): ?string
    {
        $iso = strtoupper(trim((string) $iso));

        return preg_match('/^[A-Z]{2}$/', $iso) === 1 ? $iso : null;
    }

    public static function find(?string $iso): ?array
    {
        $iso = self::normalizeIso($iso);

        return $iso === null ? null : (self::all()[$iso] ?? null);
    }

    /** País cuyo indicativo (el más largo que coincida) empieza el teléfono. Acepta +57..., 0057... o con espacios. */
    public static function byPhone(?string $phone): ?array
    {
        $p = preg_replace('/[\s().-]+/', '', (string) $phone);
        if (str_starts_with($p, '00')) {
            $p = '+' . substr($p, 2);
        }
        if ($p === '' || $p[0] !== '+') {
            return null;
        }

        $best = null;
        foreach (self::all() as $row) {
            $prefix = $row['phone_prefix'];
            if ($prefix !== '' && str_starts_with($p, $prefix) && ($best === null || strlen($prefix) > strlen($best['phone_prefix']))) {
                $best = $row;
            }
        }

        return $best;
    }

    public static function isoFromPhone(?string $phone): string
    {
        return self::byPhone($phone)['iso2'] ?? self::DEFAULT_ISO;
    }

    public static function currency(?string $iso): string
    {
        return self::find($iso)['currency'] ?? self::DEFAULT_CURRENCY;
    }

    public static function timezone(?string $iso): string
    {
        return self::find($iso)['timezone'] ?? self::DEFAULT_TIMEZONE;
    }

    /** Colombia y Panamá incorporados (mismos datos que la migración). */
    private static function fallback(): array
    {
        return [
            'CO' => ['iso2' => 'CO', 'name' => 'Colombia', 'phone_prefix' => '+57', 'currency' => 'COP', 'timezone' => 'America/Bogota',
                'payment_provider' => 'wompi', 'professional_verification' => 'rethus', 'accepts_professionals' => true, 'accepts_patients' => true],
            'PA' => ['iso2' => 'PA', 'name' => 'Panamá', 'phone_prefix' => '+507', 'currency' => 'USD', 'timezone' => 'America/Panama',
                'payment_provider' => null, 'professional_verification' => 'manual', 'accepts_professionals' => false, 'accepts_patients' => true],
        ];
    }
}
