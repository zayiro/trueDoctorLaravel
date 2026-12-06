<?php

namespace App\Services\AI\Contracts;

interface AIScribeDriver
{
    public function name(): string;

    /**
     * Estructura la transcripción en los campos del formato de nota elegido (config/clinical_notes.php).
     * Devuelve: entry_type, cie10_code, fields (clave => texto). No devuelve medicamentos: los formula el médico.
     */
    public function structureNote(string $transcript, string $noteFormat, ?\App\Services\AI\ScribeOptions $options = null): array;
}