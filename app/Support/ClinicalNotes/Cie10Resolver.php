<?php

declare(strict_types=1);

namespace App\Support\ClinicalNotes;

use Illuminate\Support\Facades\DB;

/**
 * Única regla para convertir un código CIE-10 «dicho» o devuelto por la IA en un código REAL de la tabla cie10_codes.
 * La IA no decide qué códigos existen: si el código no está en la tabla (o está inactivo), se descarta.
 */
final class Cie10Resolver
{
    /** De un texto libre («j029», «J02.9 - Faringitis») saca un código con el formato de la tabla (J02.9). null si no parece uno. */
    public static function normalize(?string $raw): ?string
    {
        $s = strtoupper(trim((string) $raw));
        if ($s === '') {
            return null;
        }
        if (! preg_match('/^([A-Z])\s*(\d{2})\s*\.?\s*(\d{1,2})?(?![0-9A-Z]|\.\s*\d)/', $s, $m)) {
            return null;
        }
        $dec = $m[3] ?? '';

        return $m[1] . $m[2] . ($dec !== '' ? '.' . $dec : '');
    }

    /** @return array{code:string, description:string}|null  Solo si el código existe y está activo en cie10_codes. */
    public static function resolve(?string $raw): ?array
    {
        $code = self::normalize($raw);
        if ($code === null) {
            return null;
        }

        try {
            $row = DB::table('cie10_codes')->where('code', $code)->where('is_active', 1)->first(['code', 'description']);
        } catch (\Throwable) {
            return null;
        }

        return $row ? ['code' => (string) $row->code, 'description' => (string) $row->description] : null;
    }
}
