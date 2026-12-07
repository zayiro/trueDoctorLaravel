<?php

namespace App\Services\AI;

use App\Services\AI\Contracts\AIScribeDriver;
use App\Support\ClinicalNotes\Cie10Resolver;
use App\Support\ClinicalNotes\ClinicalNoteFormats;

/**
 * Único camino para convertir una transcripción en nota estructurada: SOAP es un formato más
 * (config/clinical_notes.php). El código CIE-10 que sugiere la IA solo se acepta si existe en cie10_codes.
 * No se pide sugerencia de medicamentos a la IA: lo que el médico dicte queda en el texto del plan.
 */
final class ConsultationScribe
{
    public function __construct(private readonly AIScribeDriver $driver) {}

    /** Consumo de la última nota estructurada (tokens), para el registro de costos. [] si el driver no lo informa. */
    public function usage(): array
    {
        $u = $this->driver instanceof \App\Services\AI\Contracts\ReportsUsage ? $this->driver->lastUsage() : [];

        return $u === [] ? [] : $u + ['provider' => $this->driver->name(), 'model' => $u['model'] ?? ''];
    }

    public function run(string $transcript, string $noteFormat = 'soap', ?ScribeOptions $options = null): ScribeResult
    {
        $options ??= ScribeOptions::make(null, null, null);
        $format = ClinicalNoteFormats::keyFrom($noteFormat);
        $s = $this->driver->structureNote($transcript, $format, $options);

        $cie = Cie10Resolver::resolve($s['cie10_code'] ?? '');

        return new ScribeResult(
            format: $format,
            transcript: $transcript,
            entryType: (string) ($s['entry_type'] ?? 'consultation'),
            cie10Code: (string) ($cie['code'] ?? ''),
            cie10Description: (string) ($cie['description'] ?? ''),
            fields: is_array($s['fields'] ?? null) ? $s['fields'] : [],
            language: $options->language,
            mode: $options->mode,
        );
    }
}
