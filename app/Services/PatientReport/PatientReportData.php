<?php

declare(strict_types=1);

namespace App\Services\PatientReport;

use App\Models\Patient;
use App\Models\PatientHistory;

/**
 * ÚNICO lugar que decide QUÉ datos clínicos alimentan el informe y cómo se calcula su huella.
 * Nunca incluye nombre, correo, teléfono, identificación, dirección ni foto. Lo que no está aquí no cuenta para regenerar.
 */
final class PatientReportData
{
    private const SEX = ['male' => 'masculino', 'female' => 'femenino', 'other' => 'otro'];

    /** @return array<string,mixed> */
    public static function build(Patient $patient): array
    {
        $c = fn (?string $v, int $max = 300): ?string => ($s = PatientReportText::clean($v, $max)) === '' ? null : $s;

        $weight = $patient->weight !== null ? (float) $patient->weight : null;
        $height = $patient->height !== null ? (float) $patient->height : null;
        $bmi = ($weight && $height && $height > 0) ? round($weight / ($height * $height), 1) : null;

        $histories = PatientHistory::query()
            ->where('patient_id', $patient->id)
            ->whereIn('status', PatientHistory::CLOSED_STATUSES)
            ->orderByDesc('signed_at')->orderByDesc('id')
            ->limit(PatientReportSettings::maxHistories())
            ->get(['id', 'entry_type', 'cie10_code', 'soap_assessment', 'soap_plan', 'signed_at']);

        $payload = [
            'perfil' => [
                'edad'        => $patient->birth_date ? (int) $patient->birth_date->age : null,
                'sexo'        => self::SEX[(string) $patient->gender] ?? null,
                'tipo_sangre' => $patient->blood_type ?: null,
                'peso_kg'     => $weight,
                'estatura_m'  => $height,
                'imc'         => $bmi,
            ],
            'condiciones_permanentes' => $c($patient->permanent_conditions, 500),
            'alergias' => $patient->allergies()->orderBy('id')->get()->map(fn ($a) => [
                'nombre'   => $c($a->name, 120),
                'tipo'     => $a->type,
                'gravedad' => $a->severity,
                'reaccion' => $c($a->reaction, 200),
            ])->all(),
            'medicamentos_activos' => $patient->medications()->where('active', true)->orderBy('id')->get()->map(fn ($m) => [
                'nombre'     => $c($m->name, 120),
                'dosis'      => $c($m->dosage, 80),
                'frecuencia' => $c($m->frequency, 80),
                'notas'      => $c($m->notes, 160),
            ])->all(),
            'cirugias' => $patient->surgeries()->orderBy('id')->get()->map(fn ($s) => [
                'nombre'                   => $c($s->name, 120),
                'anio'                     => $s->year ? (int) $s->year : null,
                'observaciones'            => $c($s->observations, 200),
                'complicaciones_anestesia' => (bool) $s->anesthesia_complications,
                'detalle_anestesia'        => $c($s->anesthesia_details, 160),
            ])->all(),
            'antecedentes_familiares' => $patient->familyHistories()->orderBy('id')->get()->map(fn ($f) => [
                'condicion'  => $c($f->condition, 120),
                'parentesco' => $c($f->relationship, 60),
                'notas'      => $c($f->notes, 160),
            ])->all(),
            'consultas_firmadas' => $histories->map(fn ($h) => [
                'fecha'      => $h->signed_at?->format('Y-m-d'),
                'tipo'       => $h->entry_type,
                'cie10'      => $c($h->cie10_code, 20),
                'evaluacion' => $c($h->soap_assessment, 400),
                'plan'       => $c($h->soap_plan, 400),
            ])->all(),
        ];

        // Archivos adjuntos que el paciente eligió incluir y ya se leyeron (con su consentimiento aparte). Sin ellos, la clave no existe.
        $files = app(PatientAttachmentExtraction::class)->forReport($patient);
        if ($files !== []) {
            $payload['examenes_adjuntos'] = $files;
        }

        return $payload;
    }

    /** Huella de los datos relevantes. La edad no cuenta (cambia sola cada año y no justifica regenerar). */
    public static function fingerprint(array $payload): string
    {
        unset($payload['perfil']['edad']);

        return hash('sha256', (string) json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR));
    }
}
