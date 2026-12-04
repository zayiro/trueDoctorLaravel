<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Services\Countries\CountryResolver;

/**
 * latam-fase4c: reglas de la cuenta de pago según el país del beneficiario (médico o clínica).
 * Colombia sigue validándose en PartnerPayoutController con las reglas de siempre; aquí están las de los demás países.
 * Nunca lanza.
 */
final class BankAccountRules
{
    /** País (CO, PA...) del beneficiario. */
    public static function isoOf(string $class, int $id): string
    {
        try {
            $m = $class::find($id);

            return $m ? CountryResolver::isoFor($m) : 'CO';
        } catch (\Throwable) {
            return 'CO';
        }
    }

    /** @return array<string,string> tipos de documento del titular para ese país. */
    public static function idTypes(string $iso): array
    {
        $c = (array) config('bank_accounts.countries.' . strtoupper($iso), []);

        return (array) ($c['id_types'] ?? config('bank_accounts.default.id_types', ['CC' => 'Cédula de ciudadanía', 'NIT' => 'NIT', 'CE' => 'Cédula de extranjería']));
    }

    /** Letras y números en mayúscula, sin espacios ni signos. */
    public static function alnum(?string $v): string
    {
        return strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', (string) $v));
    }

    /** Reglas de validación para un país que NO es Colombia. */
    public static function rules(string $iso, bool $hasExisting): array
    {
        [$accMin, $accMax] = (array) config('bank_accounts.default.account_length', [4, 34]);
        [$idMin, $idMax]   = (array) config('bank_accounts.default.holder_length', [4, 20]);

        $length = function (int $min, int $max) {
            return function ($attr, $value, $fail) use ($min, $max) {
                if ($value === null || $value === '') { return; }
                $n = strlen(self::alnum((string) $value));
                if ($n < $min || $n > $max) { $fail('Debe tener entre ' . $min . ' y ' . $max . ' caracteres (letras y números).'); }
            };
        };

        return [
            'bank_name'           => 'required|string|max:80',
            'account_type'        => 'required|in:savings,checking',
            'account_number'      => [$hasExisting ? 'nullable' : 'required', 'regex:/^[A-Za-z0-9\s\-]+$/', $length((int) $accMin, (int) $accMax)],
            'account_holder_name' => 'required|string|max:120',
            'id_type'             => 'required|in:' . implode(',', array_keys(self::idTypes($iso))),
            'account_holder_id'   => ['required', 'regex:/^[A-Za-z0-9.\-\s]+$/', $length((int) $idMin, (int) $idMax)],
        ];
    }

    public static function messages(): array
    {
        return [
            'account_number.regex'    => 'El número de cuenta solo puede tener letras, números y guiones.',
            'account_holder_id.regex' => 'El documento solo puede tener letras, números, puntos y guiones.',
            'id_type.in'              => 'Elige un tipo de documento de la lista.',
        ];
    }
}
