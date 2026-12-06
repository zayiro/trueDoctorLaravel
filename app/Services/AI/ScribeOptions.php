<?php

namespace App\Services\AI;

/**
 * Cómo se hace una sesión del escriba: idioma de la nota, modo y país del paciente.
 * Siempre válido: cualquier valor desconocido cae al valor por defecto (nunca rompe el flujo).
 */
final class ScribeOptions
{
    public const LANGUAGES = ['es', 'en'];

    /** consultation = consulta con el paciente presente; dictation = el profesional dicta su nota. */
    public const MODES = ['consultation', 'dictation'];

    /** Países que hablan español de España. El resto del español del escriba se trata como español de Latinoamérica. */
    private const SPAIN = ['ES'];

    private function __construct(
        public readonly string $language,
        public readonly string $mode,
        public readonly ?string $countryCode,
    ) {}

    public static function make(?string $language, ?string $mode, ?string $countryCode): self
    {
        $lang = strtolower(trim((string) $language));
        if (! in_array($lang, self::LANGUAGES, true)) {
            $default = AiRegistry::defaultLanguage();
            $lang = in_array($default, self::LANGUAGES, true) ? $default : 'es';
        }

        $m = strtolower(trim((string) $mode));
        $m = in_array($m, self::MODES, true) ? $m : 'consultation';

        $cc = strtoupper(trim((string) $countryCode));
        $cc = preg_match('/^[A-Z]{2}$/', $cc) ? $cc : null;

        return new self($lang, $m, $cc);
    }

    /** Nombre del país en el idioma de la nota (o el código si el servidor no tiene soporte de nombres). */
    public function countryName(): ?string
    {
        if ($this->countryCode === null) {
            return null;
        }
        if (class_exists(\Locale::class)) {
            $name = \Locale::getDisplayRegion('-' . $this->countryCode, $this->language);
            if (is_string($name) && $name !== '' && $name !== $this->countryCode) {
                return $name;
            }
        }

        return $this->countryCode;
    }

    /** Código de idioma para el transcriptor. «es-419» solo si está activado y el paciente no es de España. */
    public function transcriptionLanguage(bool $regionalSpanish): string
    {
        if ($this->language === 'en') {
            return 'en';
        }

        return ($regionalSpanish && $this->countryCode !== null && ! in_array($this->countryCode, self::SPAIN, true)) ? 'es-419' : 'es';
    }
}
