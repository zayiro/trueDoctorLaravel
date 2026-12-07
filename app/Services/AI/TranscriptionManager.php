<?php

namespace App\Services\AI;

use App\Services\AI\Contracts\AITranscriptionDriver;
use App\Services\AI\Drivers\DeepgramDriver;

/**
 * Elige el proveedor, el idioma y el modelo de transcripción según los ajustes (AiRegistry) y las opciones de la sesión,
 * y entrega un Transcript. Es el único sitio que sabe construir un driver de transcripción.
 */
final class TranscriptionManager
{
    public function driver(?ScribeOptions $options = null): AITranscriptionDriver
    {
        return $this->build($this->languageFor($options), $this->labelsFor($options));
    }

    public function transcribe(string $audioPath, string $mimeType, ?ScribeOptions $options = null): Transcript
    {
        $lang = $this->languageFor($options);
        $labels = $this->labelsFor($options);

        try {
            $driver = $this->build($lang, $labels);
            $text = $driver->transcribe($audioPath, $mimeType);
        } catch (\RuntimeException $e) {
            // Un código regional (es-419) que el modelo no acepte devuelve HTTP 400: se reintenta con el idioma base.
            if (! (str_contains($lang, '-') && str_contains($e->getMessage(), 'HTTP 400'))) {
                throw $e;
            }
            $lang = explode('-', $lang)[0];
            $driver = $this->build($lang, $labels);
            $text = $driver->transcribe($audioPath, $mimeType);
        }

        return new Transcript($text, $lang, $driver->name(), AiRegistry::transcriptionModel($lang), $driver instanceof \App\Services\AI\Contracts\ReportsUsage ? $driver->lastUsage() : []);
    }

    private function languageFor(?ScribeOptions $options): string
    {
        $o = $options ?? ScribeOptions::make(null, null, null);

        return $o->transcriptionLanguage(AiRegistry::regionalSpanish());
    }

    /** Con el paciente presente se etiqueta quién habla; en un dictado hay una sola voz y no hace falta. */
    private function labelsFor(?ScribeOptions $options): bool
    {
        return ($options ?? ScribeOptions::make(null, null, null))->mode === 'consultation';
    }

    private function build(string $lang, bool $speakerLabels = true): AITranscriptionDriver
    {
        $provider = AiRegistry::transcriptionProvider();

        if (! AiRegistry::isEnabled($provider)) {
            throw new \RuntimeException("Transcripción: el proveedor «{$provider}» no existe o está desactivado.");
        }

        return match ($provider) {
            'deepgram' => new DeepgramDriver(
                apiKey: (string) config('ai.transcription.deepgram.api_key'),
                model: AiRegistry::transcriptionModel($lang),
                language: $lang,
                speakerLabels: $speakerLabels,
            ),
            default => throw new \InvalidArgumentException("Driver de transcripción no soportado: {$provider}"),
        };
    }
}
