<?php

declare(strict_types=1);

namespace App\Support\ClinicalNotes;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\PatientHistory;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

/**
 * Único lugar con la lógica de los formatos de nota clínica (SOAP, primera consulta, DAP, nota libre...).
 * Los datos de cada formato viven en config/clinical_notes.php: para agregar uno basta con añadir una entrada allí.
 */
final class ClinicalNoteFormats
{
    public const LEGACY_COLUMNS = ['soap_subjective', 'soap_objective', 'soap_assessment', 'soap_plan'];

    /** @return array<string, array> */
    public static function all(): array
    {
        return (array) config('clinical_notes.formats', []);
    }

    /** @return string[] */
    public static function keys(): array
    {
        return array_keys(self::all());
    }

    public static function default(): string
    {
        $d = (string) config('clinical_notes.default', 'soap');

        return isset(self::all()[$d]) ? $d : 'soap';
    }

    public static function has(?string $key): bool
    {
        return $key !== null && isset(self::all()[$key]);
    }

    /** Devuelve una clave válida; si llega vacía o desconocida, el formato por defecto (SOAP). */
    public static function keyFrom(mixed $value): string
    {
        $v = is_string($value) ? trim($value) : '';

        return self::has($v) ? $v : self::default();
    }

    public static function get(string $key): array
    {
        return self::all()[self::keyFrom($key)];
    }

    public static function version(string $key): int
    {
        return (int) (self::get($key)['version'] ?? 1);
    }

    /** SOAP conserva los nombres de campo de siempre (soap_*) para no romper formularios existentes. */
    public static function isLegacy(string $key): bool
    {
        return self::keyFrom($key) === 'soap';
    }

    /** Nombre del input de un campo. */
    public static function inputName(string $format, array $field): string
    {
        return $field['input'] ?? ('note_data[' . $field['key'] . ']');
    }

    /**
     * Reglas de validación del formato elegido. Para SOAP son exactamente las de siempre.
     */
    public static function rules(string $key, bool $signing): array
    {
        $key = self::keyFrom($key);
        $rules = ['note_format' => ['nullable', Rule::in(self::keys())]];

        if ($key === 'soap') {
            return $rules + [
                'soap_subjective' => ['nullable', 'string'],
                'soap_objective'  => ['nullable', 'string'],
                'soap_assessment' => ['required', 'string'],
                'soap_plan'       => ['nullable', 'string'],
            ];
        }

        $rules['note_data'] = ['nullable', 'array'];
        foreach (self::get($key)['fields'] as $f) {
            $required = ($f['required'] ?? false) === 'always' || ($signing && ($f['required'] ?? false) === 'sign');
            $rules['note_data.' . $f['key']] = [$required ? 'required' : 'nullable', 'string', 'max:20000'];
        }

        return $rules;
    }

    /**
     * Convierte lo validado en los atributos de PatientHistory:
     * note_format, note_format_version, note_data y las 4 columnas SOAP (compuestas).
     */
    public static function prepare(array $validated): array
    {
        $key = self::keyFrom($validated['note_format'] ?? null);

        if ($key === 'soap') {
            return [
                'note_format'         => 'soap',
                'note_format_version' => self::version('soap'),
                'note_data'           => null,
                'soap_subjective'     => self::blank($validated['soap_subjective'] ?? null),
                'soap_objective'      => self::blank($validated['soap_objective'] ?? null),
                'soap_assessment'     => self::blank($validated['soap_assessment'] ?? null),
                'soap_plan'           => self::blank($validated['soap_plan'] ?? null),
            ];
        }

        $data = [];
        foreach (self::get($key)['fields'] as $f) {
            $data[$f['key']] = trim((string) data_get($validated, 'note_data.' . $f['key'], ''));
        }

        return [
            'note_format'         => $key,
            'note_format_version' => self::version($key),
            'note_data'           => $data,
        ] + self::compose($key, $data);
    }

    /** Compone las 4 columnas SOAP a partir de los campos del formato. */
    public static function compose(string $key, array $data): array
    {
        $def = self::get($key);
        $labels = [];
        foreach ($def['fields'] as $f) {
            $labels[$f['key']] = $f['label'];
        }

        $out = [];
        foreach (self::LEGACY_COLUMNS as $col) {
            $keys = $def['legacy'][$col] ?? [];
            $parts = [];
            foreach ($keys as $k) {
                $v = trim((string) ($data[$k] ?? ''));
                if ($v === '') {
                    continue;
                }
                $parts[] = count($keys) > 1 ? ($labels[$k] ?? $k) . ': ' . $v : $v;
            }
            $out[$col] = $parts === [] ? null : implode("\n\n", $parts);
        }

        return $out;
    }

    private static function blank(mixed $v): ?string
    {
        $v = is_string($v) ? $v : null;

        return ($v === null || trim($v) === '') ? null : $v;
    }

    /** Instrucción para la IA del Scribe, construida desde la plantilla elegida. */
    public static function aiPrompt(string $key): string
    {
        $key = self::keyFrom($key);
        $def = self::get($key);

        $lines = [];
        $shape = [];
        foreach ($def['fields'] as $f) {
            $lines[] = '- "' . $f['key'] . '" (' . $f['label'] . '): ' . ($f['ai'] ?? $f['hint'] ?? '');
            $shape[] = '    "' . $f['key'] . '": "..."';
        }
        $fieldsText = implode("\n", $lines);
        $shapeText = implode(",\n", $shape);
        $label = $def['label'];

        return <<<PROMPT
Eres un asistente experto en documentación clínica. Formato de la nota: {$label}.
Recibirás la transcripción de una consulta y debes estructurarla en los campos de ese formato.

Reglas estrictas:
- Usa ÚNICAMENTE información que aparezca explícitamente en la transcripción.
- Nunca inventes diagnósticos, síntomas, dosis, hallazgos ni datos que no se mencionaron.
- Si un campo no se puede determinar, devuélvelo como cadena vacía "".
- Redacta con lenguaje clínico claro, en español.
- Responde EXCLUSIVAMENTE con un objeto JSON válido, sin texto adicional, sin Markdown ni bloques de código.

Campos del formato (usa exactamente estas claves dentro de "fields"):
{$fieldsText}

El JSON debe tener exactamente esta forma:
{
  "entry_type": "consultation" | "follow_up" | "emergency" | "note",
  "cie10_code": "código CIE-10 principal si se menciona diagnóstico, si no vacío",
  "fields": {
{$shapeText}
  },
  "medication_suggestion": {
    "name": "nombre del medicamento solo si el profesional lo prescribió, si no vacío",
    "dosage": "dosis",
    "frequency": "frecuencia",
    "notes": "indicaciones adicionales"
  }
}
PROMPT;
    }

    /** Deja solo las claves que existen en el formato y las convierte a texto. */
    public static function sanitizeAi(string $key, array $fields): array
    {
        $out = [];
        foreach (self::get($key)['fields'] as $f) {
            $v = $fields[$f['key']] ?? '';
            $out[$f['key']] = is_scalar($v) ? trim((string) $v) : '';
        }

        return $out;
    }

    /**
     * Formato sugerido para una cita. Nunca lanza error: ante cualquier duda, SOAP.
     */
    public static function suggest(?Doctor $doctor, ?int $patientId = null, ?int $appointmentId = null): string
    {
        try {
            $cfg = (array) config('clinical_notes.suggest', []);
            if (! $doctor) {
                return self::default();
            }

            if (! $patientId && $appointmentId) {
                $patientId = Appointment::whereKey($appointmentId)->value('patient_id');
            }

            $first = false;
            if ($patientId) {
                $first = ! PatientHistory::where('patient_id', $patientId)
                    ->where('doctor_id', $doctor->id)
                    ->when($appointmentId, fn ($q) => $q->where(function ($w) use ($appointmentId) {
                        $w->whereNull('appointment_id')->orWhere('appointment_id', '!=', $appointmentId);
                    }))
                    ->exists();
            }

            $names = $doctor->specialties
                ->pluck('name')
                ->map(fn ($n) => Str::of((string) $n)->ascii()->lower()->trim()->toString())
                ->all();

            $k = $first ? ($cfg['first_visit'] ?? 'first_visit') : ($cfg['followup'] ?? 'soap');
            foreach ((array) ($cfg['by_specialty'] ?? []) as $rule) {
                if (array_intersect($names, (array) ($rule['names'] ?? [])) !== []) {
                    $k = $first ? ($rule['first'] ?? $k) : ($rule['followup'] ?? $k);
                    break;
                }
            }

            return self::keyFrom($k);
        } catch (Throwable) {
            return self::default();
        }
    }
}
