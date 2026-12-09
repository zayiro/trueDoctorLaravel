<?php

declare(strict_types=1);

namespace App\Services\Exams;

/**
 * Textos (prompts) del análisis de exámenes con IA. Único lugar donde viven: los usan el análisis de pago
 * de /medical-analysis y la lectura de los archivos del perfil del paciente.
 * Los textos son los mismos que tenía MedicalAnalysisController; no se cambió ninguna palabra.
 */
final class ExamPrompts
{
    /**
     * Generar prompts para IA: prompt en español más la instrucción de idioma.
     */
    public static function build(string $language, string $clinicalReason, string $additionalDetails, ?string $examType = null): array
    {
        [$systemPrompt, $userTemplate] = self::template($clinicalReason, $additionalDetails, $examType);

        $languageInstructions = match ($language) {
            'en' => 'Responde SOLO en Ingles.',
            'fr' => 'Responde SOLO en Frances.',
            'pt' => 'Responde SOLO en Portugues.',
            'de' => 'Responde SOLO en Alemán.',
            default => 'Responde SOLO en Español.'
        };

        $listaSlugs = "'" . implode("', '", config('ai_specialties.allowed')) . "'";
        $fallback = config('ai_specialties.fallback');

        $specialtyRule = "REGLA CRÍTICA: en el campo 'especialidad_slug' usa OBLIGATORIAMENTE uno de estos valores exactos (minúsculas, sin acentos): {$listaSlugs}. Elige la especialidad que mejor trate la condición principal del paciente (por ejemplo, diabetes o problemas de tiroides → 'endocrinologia'). Si tienes dudas, usa '{$fallback}'.";

        $userText = "CONTEXTO DEL PACIENTE:\n- Motivo: {$clinicalReason}\n- Detalles: {$additionalDetails}\n\n" . $userTemplate . "\n\n{$specialtyRule}\n\n{$languageInstructions}";

        return [$systemPrompt, $userText];
    }

    /**
     * Prompts en español (diferenciados por tipo de examen)
     */
    private static function template(string $clinicalReason, string $additionalDetails, ?string $examType = null): array
    {
        $patientContext = "CONTEXTO DEL PACIENTE:\n- Motivo: {$clinicalReason}\n- Detalles: {$additionalDetails}";

        if ($examType === ExamAnalyzer::DOCUMENT_TYPE) {
            $userText = "Este archivo es un documento médico que el propio paciente adjuntó a su historia clínica (puede ser un resultado de laboratorio, un estudio de imagenología, una epicrisis, el informe de un especialista u otro). Extrae de forma fiel:\n\n1. HALLAZGOS CLAVE: diagnósticos, valores fuera de rango y conclusiones del documento, cada uno con su valor tal como aparece\n2. CONCLUSIÓN: un resumen corto de lo que dice el documento\n3. RECOMENDACIONES: solo las que el propio documento indique\n\nNo inventes nada que no esté en el documento. Si algo no es legible, indícalo. NO transcribas el nombre, el documento de identidad, la dirección, el teléfono ni el correo de ninguna persona.";

            $systemPrompt = "Actúa como un asistente que extrae información de documentos médicos con fidelidad, sin interpretar de más.

            IMPORTANTE:
            - Usa solo lo que está escrito en el documento
            - Si un valor o una palabra no es legible, indícalo sin inventar
            - No des diagnósticos propios ni cambies tratamientos
            - Nunca incluyas datos que identifiquen a una persona (nombre, documento, dirección, teléfono, correo)

            TONO: Claro, neutro y breve.";

            return [$systemPrompt, $userText];
        }

        if (in_array($examType, ExamAnalyzer::IMAGING_TYPES, true)) {
            $userText = "{$patientContext}\n\nAnaliza este estudio de imagenología como un experto radiólogo. Proporciona:\n\n1. HALLAZGOS CLAVE: Las observaciones más importantes\n2. ÁREAS DE INTERÉS CLÍNICO: Qué requiere seguimiento\n3. IMPRESIÓN RADIOLÓGICA: Posibles diagnósticos\n4. RECOMENDACIONES: Estudios de seguimiento y vigilancia\n\nSé preciso pero accesible para el paciente. Indica claramente si algo requiere atención urgente.";

            $systemPrompt = "Actúa como un radiólogo clínico experto con excelentes habilidades de comunicación.

            Tu tarea: analizar imagenología, identificar hallazgos relevantes,
            explicar al paciente qué significan, dar recomendaciones claras.

            IMPORTANTE:
            - Si la imagen no es legible, indícalo sin inventar hallazgos
            - Sé específico: localización, tamaño, características de los hallazgos
            - Explica de forma sencilla qué es cada hallazgo
            - Siempre incluye descargo: 'Este análisis requiere validación por radiólogo certificado'

            TONO: Amable, profesional, sin tecnicismos innecesarios.";
        } else {
            $userText = "{$patientContext}\n\nAnaliza visualmente estos resultados de laboratorio como un médico especialista. Proporciona:\n\n1. PARÁMETROS ANORMALES: Cuáles están fuera de rango\n2. INTERPRETACIÓN: Qué significan estos resultados\n3. CORRELACIONES: Patrones entre valores\n4. RECOMENDACIONES: Próximos pasos y seguimiento\n\nExplica en lenguaje natural de paciente. Indica si hay algo que requiera atención urgente.";

            $systemPrompt = "Actúa como un médico patólogo clínico experto con excelente comunicación humana.

            Tu tarea: analizar resultados de laboratorio, identificar anormalidades,
            explicar al paciente qué significan, dar recomendaciones claras.

            IMPORTANTE:
            - Si algún valor no es legible, indícalo sin inventar datos
            - Sé específico con valores y rangos de referencia
            - Explica cada parámetro en lenguaje simple
            - Siempre incluye descargo: 'Este análisis requiere validación por médico certificado'

            TONO: Amable, profesional, sin tecnicismos innecesarios.";
        }

        return [$systemPrompt, $userText];
    }}
