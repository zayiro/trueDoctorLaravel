<?php

namespace App\Support;

/**
 * Texto de «Enfermedades que atiendo» (medical_expertises): limpieza y lectura en UN solo sitio.
 * Lo usan el panel del médico (al guardar) y la ficha pública (al mostrar y al armar el JSON-LD).
 */
final class ExpertiseText
{
    /** Síntomas máximos por enfermedad (más de eso se ve como relleno para los buscadores). */
    public const MAX_SYMPTOMS = 15;

    /** Largo máximo de cada síntoma. */
    public const MAX_SYMPTOM_LENGTH = 60;

    /** Nombre de la enfermedad: sin etiquetas, sin espacios repetidos. */
    public static function name(?string $raw): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', strip_tags((string) $raw)));
    }

    /**
     * Síntomas separados por coma, punto y coma o salto de línea → lista limpia, sin repetidos (sin importar mayúsculas)
     * y recortada a MAX_SYMPTOMS.
     *
     * @return list<string>
     */
    public static function parse(?string $raw): array
    {
        $out  = [];
        $seen = [];
        foreach (preg_split('/[,;\n]+/u', (string) $raw) ?: [] as $piece) {
            $text = mb_substr(self::name($piece), 0, self::MAX_SYMPTOM_LENGTH);
            $text = trim($text);
            if ($text === '') {
                continue;
            }
            $key = mb_strtolower($text);
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $out[]      = $text;
            if (count($out) >= self::MAX_SYMPTOMS) {
                break;
            }
        }

        return $out;
    }

    /** Lo mismo que parse(), pero como texto «a, b, c» listo para guardar en la columna. */
    public static function normalize(?string $raw): string
    {
        return implode(', ', self::parse($raw));
    }
}
