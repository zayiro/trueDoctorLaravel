<?php

namespace App\Services\AI\Contracts;

interface AIScribeDriver
{
    public function name(): string;

    /**
     * Estructura la transcripción de una consulta en los campos
     * de patient_histories + sugerencia opcional de medicamento.
     */
    public function structureConsultation(string $transcript): array;

    /**
     * Estructura la transcripción en los campos del formato de nota elegido (config/clinical_notes.php).
     * Devuelve: entry_type, cie10_code, fields (clave => texto), medication_suggestion.
     */
    public function structureNote(string $transcript, string $noteFormat): array;
}