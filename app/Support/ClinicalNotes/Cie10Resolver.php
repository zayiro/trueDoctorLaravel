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
    /** De un texto libre («j029», «J02.9 - Faringitis») saca el código canónico (J02.9). null si no parece uno. La regla vive en Cie10Format. */
    public static function normalize(?string $raw): ?string
    {
        $p = \App\Services\Cie10\Cie10Format::extract((string) $raw);

        // Si tras el código queda un pedazo de código («J02.9abc» → resto «.9abc»), es basura: se descarta, no se adivina J02.
        return ($p === null || str_starts_with($p['rest'], '.')) ? null : $p['code'];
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
