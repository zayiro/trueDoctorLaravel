<?php

/**
 * Formatos de nota clínica de OpenDoctor.
 *
 * PARA AGREGAR UN FORMATO NUEVO: añade una entrada en 'formats' (copia una existente) y listo:
 * el selector, la validación, el guardado, el Scribe IA y la compatibilidad con SOAP lo toman de aquí.
 * No hay que tocar controladores ni vistas.
 *
 * Cada campo:
 *   key         identificador estable (se guarda en note_data; no lo cambies una vez en producción)
 *   label/hint  textos del formulario
 *   rows        alto del cuadro de texto
 *   required    false | 'sign' (obligatorio al firmar) | 'always' (también en borrador)
 *   ai          instrucción para la IA (qué debe ir en este campo)
 *
 * 'legacy' compone las 4 columnas SOAP de patient_histories a partir de los campos del formato, para que
 * todo lo que ya lee SOAP (vista del paciente, PDF, descargar mis datos, popup de notas) siga funcionando.
 * Si una columna recibe varios campos, se guardan como «Etiqueta: texto».
 * 'version' sube cuando cambias los campos de un formato (las notas ya guardadas conservan la suya).
 */
return [

    'default' => 'soap',

    'formats' => [

        'soap' => [
            'label'       => 'SOAP (control o seguimiento)',
            'description' => 'Subjetivo, Objetivo, Análisis y Plan.',
            'version'     => 1,
            'fields' => [
                ['key' => 'subjective', 'input' => 'soap_subjective', 'badge' => 'S', 'label' => 'Subjetivo', 'hint' => 'Motivo de consulta y síntomas referidos por el paciente', 'placeholder' => 'Paciente refiere...', 'rows' => 3, 'required' => 'sign',
                    'ai' => 'Motivo de consulta y síntomas referidos por el paciente en sus propias palabras.'],
                ['key' => 'objective', 'input' => 'soap_objective', 'badge' => 'O', 'label' => 'Objetivo', 'hint' => 'Signos vitales, examen físico y resultados', 'placeholder' => 'TA, FC, FR, T°, hallazgos del examen...', 'rows' => 3, 'required' => false,
                    'ai' => 'Hallazgos del examen físico, signos vitales y resultados de exámenes mencionados.'],
                ['key' => 'assessment', 'input' => 'soap_assessment', 'badge' => 'A', 'label' => 'Análisis / Diagnóstico', 'hint' => 'Impresión diagnóstica e interpretación clínica', 'placeholder' => 'Diagnóstico principal: ...', 'rows' => 3, 'required' => 'always',
                    'ai' => 'Diagnóstico o impresión diagnóstica con lenguaje clínico.'],
                ['key' => 'plan', 'input' => 'soap_plan', 'badge' => 'P', 'label' => 'Plan', 'hint' => 'Tratamiento, medicamentos, remisiones y fecha de control', 'placeholder' => '1. Medicamento — dosis — frecuencia', 'rows' => 4, 'required' => 'sign',
                    'ai' => 'Tratamiento indicado, medicamentos, remisiones, recomendaciones y fecha de control.'],
            ],
            'legacy' => [
                'soap_subjective' => ['subjective'],
                'soap_objective'  => ['objective'],
                'soap_assessment' => ['assessment'],
                'soap_plan'       => ['plan'],
            ],
        ],

        'first_visit' => [
            'label'       => 'Primera consulta (anamnesis y examen físico)',
            'description' => 'Historia completa para la primera atención de un paciente.',
            'version'     => 1,
            'fields' => [
                ['key' => 'reason', 'label' => 'Motivo de consulta', 'hint' => 'Por qué consulta, en palabras del paciente', 'rows' => 2, 'required' => 'sign',
                    'ai' => 'Motivo de consulta, en las palabras del paciente.'],
                ['key' => 'current_illness', 'label' => 'Enfermedad actual', 'hint' => 'Inicio, evolución, síntomas asociados y tratamientos previos', 'rows' => 4, 'required' => 'sign',
                    'ai' => 'Historia de la enfermedad actual: inicio, evolución, síntomas asociados, factores que mejoran o empeoran y tratamientos previos.'],
                ['key' => 'history', 'label' => 'Antecedentes', 'hint' => 'Personales, familiares, quirúrgicos, alérgicos y medicamentos', 'rows' => 3, 'required' => false,
                    'ai' => 'Antecedentes personales, familiares, quirúrgicos, alérgicos y medicamentos que se mencionaron.'],
                ['key' => 'systems_review', 'label' => 'Revisión por sistemas', 'hint' => 'Síntomas por aparatos y sistemas', 'rows' => 3, 'required' => false,
                    'ai' => 'Revisión por sistemas: síntomas positivos y negativos por aparatos que se mencionaron.'],
                ['key' => 'physical_exam', 'label' => 'Examen físico', 'hint' => 'Signos vitales y hallazgos por región o sistema', 'rows' => 4, 'required' => false,
                    'ai' => 'Signos vitales y hallazgos del examen físico mencionados.'],
                ['key' => 'assessment', 'label' => 'Impresión diagnóstica', 'hint' => 'Diagnóstico principal y diferenciales', 'rows' => 3, 'required' => 'always',
                    'ai' => 'Impresión diagnóstica y diagnósticos diferenciales, con lenguaje clínico.'],
                ['key' => 'plan', 'label' => 'Plan de manejo', 'hint' => 'Tratamiento, órdenes, remisiones, signos de alarma y control', 'rows' => 4, 'required' => 'sign',
                    'ai' => 'Plan: tratamiento, medicamentos, exámenes u órdenes, remisiones, signos de alarma y fecha de control.'],
            ],
            'legacy' => [
                'soap_subjective' => ['reason', 'current_illness', 'history', 'systems_review'],
                'soap_objective'  => ['physical_exam'],
                'soap_assessment' => ['assessment'],
                'soap_plan'       => ['plan'],
            ],
        ],

        'dap_first' => [
            'label'       => 'Psicología: primera sesión',
            'description' => 'Motivo, historia, estado mental, impresión diagnóstica y plan terapéutico.',
            'version'     => 1,
            'fields' => [
                ['key' => 'reason', 'label' => 'Motivo de consulta', 'hint' => 'Qué lo trae y qué espera de la terapia', 'rows' => 3, 'required' => 'sign',
                    'ai' => 'Motivo de consulta y expectativas de la persona.'],
                ['key' => 'personal_family_history', 'label' => 'Historia personal y familiar', 'hint' => 'Contexto de vida, familia, trabajo o estudio, antecedentes relevantes', 'rows' => 4, 'required' => false,
                    'ai' => 'Historia personal, familiar, social, laboral o escolar y antecedentes psicológicos o psiquiátricos que se mencionaron.'],
                ['key' => 'mental_state', 'label' => 'Estado mental y observaciones', 'hint' => 'Apariencia, afecto, pensamiento, conducta durante la sesión', 'rows' => 3, 'required' => false,
                    'ai' => 'Observaciones del profesional sobre el estado mental y la conducta durante la sesión, solo si las mencionó.'],
                ['key' => 'assessment', 'label' => 'Impresión diagnóstica', 'hint' => 'Hipótesis diagnóstica y formulación del caso', 'rows' => 3, 'required' => 'always',
                    'ai' => 'Impresión diagnóstica o formulación del caso, solo si el profesional la expresó.'],
                ['key' => 'plan', 'label' => 'Plan terapéutico', 'hint' => 'Objetivos, enfoque, frecuencia de sesiones y tareas', 'rows' => 4, 'required' => 'sign',
                    'ai' => 'Plan terapéutico: objetivos, enfoque, frecuencia de sesiones, tareas y remisiones.'],
            ],
            'legacy' => [
                'soap_subjective' => ['reason', 'personal_family_history'],
                'soap_objective'  => ['mental_state'],
                'soap_assessment' => ['assessment'],
                'soap_plan'       => ['plan'],
            ],
        ],

        'dap_followup' => [
            'label'       => 'Psicología: seguimiento (DAP)',
            'description' => 'Datos, Análisis y Plan para las sesiones de seguimiento.',
            'version'     => 1,
            'fields' => [
                ['key' => 'data', 'badge' => 'D', 'label' => 'Datos', 'hint' => 'Lo que la persona trae a la sesión y lo que observas', 'rows' => 4, 'required' => 'sign',
                    'ai' => 'Datos de la sesión: lo que la persona trajo, lo que relató y lo que el profesional observó.'],
                ['key' => 'assessment', 'badge' => 'A', 'label' => 'Análisis', 'hint' => 'Tu lectura clínica: avance, dificultades, riesgos', 'rows' => 3, 'required' => 'always',
                    'ai' => 'Análisis clínico del profesional: avances, dificultades y riesgos, solo si los expresó.'],
                ['key' => 'plan', 'badge' => 'P', 'label' => 'Plan', 'hint' => 'Intervenciones, tareas y próxima sesión', 'rows' => 3, 'required' => 'sign',
                    'ai' => 'Plan: intervenciones realizadas o previstas, tareas y fecha de la próxima sesión.'],
            ],
            'legacy' => [
                'soap_subjective' => ['data'],
                'soap_objective'  => [],
                'soap_assessment' => ['assessment'],
                'soap_plan'       => ['plan'],
            ],
        ],

        'free' => [
            'label'       => 'Nota libre estructurada',
            'description' => 'Texto libre con diagnóstico y plan.',
            'version'     => 1,
            'fields' => [
                ['key' => 'content', 'label' => 'Contenido de la nota', 'hint' => 'Describe la atención con tus palabras', 'rows' => 7, 'required' => 'sign',
                    'ai' => 'Resumen narrativo y ordenado de la atención.'],
                ['key' => 'assessment', 'label' => 'Diagnóstico o impresión', 'hint' => 'Obligatorio para firmar', 'rows' => 2, 'required' => 'always',
                    'ai' => 'Diagnóstico o impresión diagnóstica, con lenguaje clínico.'],
                ['key' => 'plan', 'label' => 'Plan', 'hint' => 'Conducta, recomendaciones y control', 'rows' => 3, 'required' => false,
                    'ai' => 'Conducta, recomendaciones y fecha de control.'],
            ],
            'legacy' => [
                'soap_subjective' => ['content'],
                'soap_objective'  => [],
                'soap_assessment' => ['assessment'],
                'soap_plan'       => ['plan'],
            ],
        ],
    ],

    // Formato sugerido (el médico siempre puede cambiarlo).
    'suggest' => [
        // Especialidades (en minúsculas y sin tilde) que usan el formato de psicología.
        'dap_specialties' => ['psicologia', 'neuropsicologia', 'psicoanalista', 'psicopedagogo'],
        'dap_first'       => 'dap_first',
        'dap_followup'    => 'dap_followup',
        'first_visit'     => 'first_visit',
        'followup'        => 'soap',
    ],
];
