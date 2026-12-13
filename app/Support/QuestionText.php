<?php

namespace App\Support;

/** Limpieza del texto de una pregunta (una sola fuente: la usan el formulario y los servicios). */
final class QuestionText
{
    /** Sin etiquetas, sin espacios repetidos, máximo un renglón en blanco seguido. */
    public static function clean(?string $raw): string
    {
        $text = strip_tags(str_replace(["\r\n", "\r"], "\n", (string) $raw));
        $text = (string) preg_replace('/[ \t]+/u', ' ', $text);
        $text = (string) preg_replace('/ *\n */u', "\n", $text);
        $text = (string) preg_replace('/\n{3,}/u', "\n\n", $text);

        return trim($text);
    }

    public static function length(string $text): int
    {
        return mb_strlen($text);
    }

    public static function hasLetters(string $text): bool
    {
        return (bool) preg_match('/\p{L}{3,}/u', $text);
    }

    /** ¿Trae un correo, enlace o teléfono? (las respuestas de los médicos no pueden publicar datos de contacto). */
    public static function hasContactData(string $text): bool
    {
        return (bool) preg_match('/@|https?:|www\.|(?<!\d)\+?\d(?:[ .\-]?\d){6,}/u', $text);
    }
}
