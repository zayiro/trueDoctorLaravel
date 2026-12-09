<?php

declare(strict_types=1);

namespace App\Services\Patients;

use App\Models\Patient;
use App\Models\PatientSectionDeclaration;
use App\Models\User;
use Throwable;

/**
 * ÚNICA fuente de la verdad del «puntaje de perfil clínico» del paciente (0-100).
 * Lo consumen el correo de bienvenida, la tarjeta del dashboard, la barra del menú y (fases siguientes)
 * los recordatorios y el informe con IA. Pesos y umbral: PatientProfileSettings (editables en el admin).
 *
 * Una sección cuenta como completa si tiene datos o si el paciente declaró «no tengo ninguna»
 * (solo las secciones con 'declarable' => true; las de datos personales/medidas se completan con campos).
 */
final class PatientProfileScore
{
    /** key => etiqueta, peso de fábrica, ruta donde se completa, si admite «no tengo ninguna». */
    public const SECTIONS = [
        'personal'    => ['label' => 'Datos personales',        'weight' => 15, 'route' => 'patient.patient-identification.index', 'declarable' => false],
        'measures'    => ['label' => 'Medidas y tipo de sangre', 'weight' => 15, 'route' => 'patient.patient-identification.index', 'declarable' => false],
        'conditions'  => ['label' => 'Condiciones permanentes', 'weight' => 10, 'route' => 'patient.patient-identification.index', 'declarable' => true],
        'allergies'   => ['label' => 'Alergias',                'weight' => 15, 'route' => 'patient.allergies.index',   'declarable' => true],
        'medications' => ['label' => 'Medicamentos',            'weight' => 15, 'route' => 'patient.medications.index', 'declarable' => true],
        'surgeries'   => ['label' => 'Cirugías',                'weight' => 10, 'route' => 'patient.surgeries.index',   'declarable' => true],
        'family'      => ['label' => 'Antecedentes familiares', 'weight' => 15, 'route' => 'patient.family-history.index', 'declarable' => true],
        'attachments' => ['label' => 'Exámenes y archivos',     'weight' => 5,  'route' => 'patient.history.index',     'declarable' => true],
    ];

    /** Campos que componen cada sección «por campos» (fracción llena / total). */
    private const FIELDS = [
        'personal' => ['birth_date', 'gender', 'phone', 'city_id', 'emergency_contact_name', 'emergency_contact_phone'],
        'measures' => ['blood_type', 'weight', 'height'],
    ];

    /** Relación que prueba que la sección tiene datos. */
    private const RELATIONS = [
        'allergies'   => 'allergies',
        'medications' => 'medications',
        'surgeries'   => 'surgeries',
        'family'      => 'familyHistories',
        'attachments' => 'attachments',
    ];

    /** @var array<int,array> memoria por petición: el menú lateral se dibuja en cada página. */
    private static array $memo = [];

    public static function flush(?int $patientId = null): void
    {
        if ($patientId === null) {
            self::$memo = [];
        } else {
            unset(self::$memo[$patientId]);
        }
    }

    public static function declarable(string $section): bool
    {
        return (bool) (self::SECTIONS[$section]['declarable'] ?? false);
    }

    public static function forUser(?User $user): ?array
    {
        if (!$user || $user->role !== 'patient') {
            return null;
        }
        $patient = $user->patient;

        return $patient ? self::for($patient) : null;
    }

    /**
     * @return array{percent:int, threshold:int, eligible:bool, complete:bool, sections:array<string,array>, missing:array<string,array>}
     */
    public static function for(Patient $patient): array
    {
        $id = (int) $patient->id;
        if (isset(self::$memo[$id])) {
            return self::$memo[$id];
        }

        // Una sola consulta con «¿tiene filas?» de cada relación + una de las declaraciones.
        $p = Patient::query()->whereKey($id)->withExists(array_values(self::RELATIONS))->first() ?? $patient;
        $declared = PatientSectionDeclaration::query()->where('patient_id', $id)->pluck('section')->all();

        $sections = [];
        $totalWeight = 0;
        $earnedWeight = 0.0;

        foreach (self::SECTIONS as $key => $def) {
            $weight = PatientProfileSettings::weight($key);
            [$fraction, $status] = self::evaluate($key, $p, $declared);
            $earned = $weight * $fraction;
            $totalWeight += $weight;
            $earnedWeight += $earned;

            $sections[$key] = [
                'key'        => $key,
                'label'      => $def['label'],
                'route'      => $def['route'],
                'declarable' => $def['declarable'],
                'weight'     => $weight,
                'fraction'   => $fraction,
                'earned'     => $earned,
                'status'     => $status, // filled | declared | partial | missing
                'complete'   => $fraction >= 1.0,
            ];
        }

        $percent = $totalWeight > 0 ? (int) round($earnedWeight / $totalWeight * 100) : 0;
        $threshold = PatientProfileSettings::threshold();
        $missing = array_filter($sections, fn (array $s) => $s['weight'] > 0 && !$s['complete']);

        return self::$memo[$id] = [
            'percent'   => $percent,
            'threshold' => $threshold,
            'eligible'  => $percent >= $threshold,
            'complete'  => $missing === [],
            'sections'  => $sections,
            'missing'   => $missing,
        ];
    }

    /** @return array{0:float,1:string} fracción completada (0-1) y estado. */
    private static function evaluate(string $key, Patient $p, array $declared): array
    {
        if (isset(self::FIELDS[$key])) {
            $fields = self::FIELDS[$key];
            $filled = 0;
            foreach ($fields as $f) {
                if (self::hasValue($p, $f)) {
                    $filled++;
                }
            }
            $fraction = $filled / count($fields);

            return [$fraction, $fraction >= 1.0 ? 'filled' : ($filled > 0 ? 'partial' : 'missing')];
        }

        if ($key === 'conditions') {
            if (self::hasValue($p, 'permanent_conditions')) {
                return [1.0, 'filled'];
            }

            return in_array($key, $declared, true) ? [1.0, 'declared'] : [0.0, 'missing'];
        }

        $relation = self::RELATIONS[$key] ?? null;
        if ($relation !== null) {
            $exists = (bool) $p->getAttribute(\Illuminate\Support\Str::snake($relation) . '_exists');
            if ($exists) {
                return [1.0, 'filled'];
            }
        }

        return in_array($key, $declared, true) ? [1.0, 'declared'] : [0.0, 'missing'];
    }

    private static function hasValue(Patient $p, string $field): bool
    {
        try {
            $v = $p->getAttribute($field);
        } catch (Throwable) {
            return false; // dato cifrado ilegible: no cuenta
        }

        if ($v === null) {
            return false;
        }
        if (is_string($v)) {
            return trim($v) !== '';
        }

        return true;
    }
}
