<?php

namespace App\Services\AI;

/**
 * Resultado de una transcripción, independiente del proveedor que la hizo.
 * Más adelante se le agregan los segmentos por hablante (médico / paciente).
 */
final class Transcript
{
    public function __construct(
        public readonly string $text,
        public readonly string $language,
        public readonly string $provider,
        public readonly string $model,
    ) {}
}
