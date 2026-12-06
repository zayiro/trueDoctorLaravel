<?php

namespace App\Services\AI;

/**
 * Resultado de estructurar una consulta, igual para todos los formatos de nota (SOAP incluido).
 * toCache() es lo que lee la pantalla: una sola forma para todos los formatos; los campos van por la clave
 * del formato (en SOAP: subjective, objective, assessment, plan).
 * No incluye sugerencia de medicamentos: la fórmula la hace el médico a mano.
 */
final class ScribeResult
{
    public function __construct(
        public readonly string $format,
        public readonly string $transcript,
        public readonly string $entryType,
        public readonly string $cie10Code,
        public readonly string $cie10Description,
        /** @var array<string,string> clave del campo => texto */
        public readonly array $fields,
        public readonly string $language = 'es',
        public readonly string $mode = 'consultation',
    ) {}

    /** Lo que se guarda en la caché del job y lee el endpoint de estado. */
    public function toCache(): array
    {
        return [
            'status'            => 'ready',
            'note_format'       => $this->format,
            'transcript'        => $this->transcript,
            'entry_type'        => $this->entryType,
            'cie10_code'        => $this->cie10Code,
            'cie10_description' => $this->cie10Description,
            'fields'            => $this->fields,
            'language'          => $this->language,
            'mode'              => $this->mode,
        ];
    }
}
