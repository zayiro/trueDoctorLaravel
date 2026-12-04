<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Un solo lugar para mostrar dinero según la moneda.
 *
 * Colombia (COP) se ve exactamente como siempre: "$1.234.567 COP" (sin decimales, punto de miles).
 * Dólares (USD): "$1,234.50 USD". Una moneda inválida o vacía cae en COP.
 * Los formatos de las demás monedas son los convencionales de cada país: REVISAR al abrir cada país.
 */
final class Money
{
    public const DEFAULT_CURRENCY = 'COP';

    /** [decimales, separador decimal, separador de miles] */
    private const FORMATS = [
        'COP' => [0, ',', '.'],
        'USD' => [2, '.', ','],
        'CLP' => [0, ',', '.'],
        'PYG' => [0, ',', '.'],
        'ARS' => [2, ',', '.'],
        'BRL' => [2, ',', '.'],
        'UYU' => [2, ',', '.'],
        'BOB' => [2, ',', '.'],
        'VES' => [2, ',', '.'],
        'PEN' => [2, '.', ','],
        'MXN' => [2, '.', ','],
        'EUR' => [2, ',', '.'],
    ];

    private const SYMBOLS = [
        'COP' => '$', 'USD' => '$', 'CLP' => '$', 'ARS' => '$', 'UYU' => '$', 'MXN' => '$',
        'BRL' => 'R$', 'PEN' => 'S/', 'PYG' => '₲', 'BOB' => 'Bs.', 'VES' => 'Bs.', 'EUR' => '€',
    ];

    /** Código de moneda válido (3 letras en mayúscula) o COP. */
    public static function currency(?string $currency): string
    {
        $c = strtoupper(trim((string) $currency));

        return preg_match('/^[A-Z]{3}$/', $c) === 1 ? $c : self::DEFAULT_CURRENCY;
    }

    public static function decimals(?string $currency): int
    {
        return (self::FORMATS[self::currency($currency)] ?? [2])[0];
    }

    /** Monto en unidades de la moneda (pesos, dólares...). $withCode agrega el código al final. */
    public static function format(float|int|string|null $amount, ?string $currency = null, bool $withCode = true): string
    {
        $cur = self::currency($currency);
        [$decimals, $dec, $thousands] = self::FORMATS[$cur] ?? [2, '.', ','];
        $symbol = self::SYMBOLS[$cur] ?? ($cur . ' ');

        $n = is_numeric($amount) ? (float) $amount : 0.0;
        $abs = round(abs($n), $decimals);
        $sign = ($n < 0 && $abs > 0) ? '-' : '';

        return $sign . $symbol . number_format($abs, $decimals, $dec, $thousands) . ($withCode ? ' ' . $cur : '');
    }

    /** Monto en centavos (como se guarda en payments). */
    public static function formatCents(int|string|null $cents, ?string $currency = null, bool $withCode = true): string
    {
        return self::format(((float) (is_numeric($cents) ? $cents : 0)) / 100, $currency, $withCode);
    }
}
