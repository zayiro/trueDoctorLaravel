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

        // ───────────── Fase 2: pediatría, odontología y epicrisis ─────────────

        'pediatric_first' => [
            'label'       => 'Pediatría: primera consulta',
            'description' => 'Historia pediátrica completa: antecedentes perinatales, desarrollo, vacunación y crecimiento.',
            'version'     => 1,
            'fields' => [
                ['key' => 'reason', 'label' => 'Motivo de consulta', 'hint' => 'Por qué consultan, en palabras del niño o del acompañante', 'rows' => 2, 'required' => 'sign',
                    'ai' => 'Motivo de consulta tal como lo expresó el acompañante o el niño.'],
                ['key' => 'current_illness', 'label' => 'Enfermedad actual', 'hint' => 'Inicio, evolución, síntomas asociados y tratamientos recibidos', 'rows' => 4, 'required' => 'sign',
                    'ai' => 'Inicio, evolución, síntomas asociados y manejo previo de la enfermedad actual.'],
                ['key' => 'perinatal', 'label' => 'Antecedentes perinatales', 'hint' => 'Embarazo, parto, peso y talla al nacer, adaptación neonatal', 'rows' => 3, 'required' => false,
                    'ai' => 'Antecedentes del embarazo, parto y recién nacido (edad gestacional, peso y talla al nacer, complicaciones) solo si se mencionaron.'],
                ['key' => 'history', 'label' => 'Antecedentes personales y familiares', 'hint' => 'Enfermedades, hospitalizaciones, cirugías, alergias, medicamentos y familiares', 'rows' => 3, 'required' => false,
                    'ai' => 'Antecedentes patológicos, quirúrgicos, alérgicos, medicamentos y antecedentes familiares mencionados.'],
                ['key' => 'feeding_development', 'label' => 'Alimentación y desarrollo', 'hint' => 'Lactancia, alimentación, hitos del desarrollo, sueño y escolaridad', 'rows' => 3, 'required' => false,
                    'ai' => 'Lactancia y alimentación, hitos del desarrollo psicomotor, sueño y escolaridad mencionados.'],
                ['key' => 'vaccination', 'label' => 'Esquema de vacunación', 'hint' => 'Vacunas recibidas y pendientes', 'rows' => 2, 'required' => false,
                    'ai' => 'Estado del esquema de vacunación, solo si se mencionó.'],
                ['key' => 'growth', 'label' => 'Crecimiento y signos vitales', 'hint' => 'Peso, talla, perímetro cefálico, IMC, percentiles, FC, FR, temperatura, saturación', 'rows' => 3, 'required' => false,
                    'ai' => 'Medidas antropométricas y signos vitales dictados (peso, talla, perímetro cefálico, IMC, percentiles, FC, FR, temperatura, saturación). No calcules ni inventes valores.'],
                ['key' => 'physical_exam', 'label' => 'Examen físico', 'hint' => 'Hallazgos por sistemas', 'rows' => 4, 'required' => false,
                    'ai' => 'Hallazgos del examen físico por sistemas dictados por el profesional.'],
                ['key' => 'assessment', 'label' => 'Impresión diagnóstica', 'hint' => 'Diagnóstico principal y diferenciales', 'rows' => 3, 'required' => 'always',
                    'ai' => 'Impresión diagnóstica y diferenciales dichos por el profesional.'],
                ['key' => 'plan', 'label' => 'Plan y recomendaciones a los cuidadores', 'hint' => 'Tratamiento, signos de alarma, controles y remisiones', 'rows' => 4, 'required' => 'sign',
                    'ai' => 'Tratamiento indicado, signos de alarma explicados, controles y remisiones.'],
            ],
            'legacy' => [
                'soap_subjective' => ['reason', 'current_illness', 'perinatal', 'history', 'feeding_development', 'vaccination'],
                'soap_objective'  => ['growth', 'physical_exam'],
                'soap_assessment' => ['assessment'],
                'soap_plan'       => ['plan'],
            ],
        ],

        'pediatric_followup' => [
            'label'       => 'Pediatría: control',
            'description' => 'Evolución desde el último control, crecimiento, examen, diagnóstico y plan.',
            'version'     => 1,
            'fields' => [
                ['key' => 'evolution', 'label' => 'Evolución desde el último control', 'hint' => 'Cómo ha estado, síntomas, adherencia al tratamiento', 'rows' => 3, 'required' => 'sign',
                    'ai' => 'Cómo ha evolucionado el niño desde el último control según el acompañante.'],
                ['key' => 'development', 'label' => 'Desarrollo, alimentación y vacunación', 'hint' => 'Cambios o novedades', 'rows' => 2, 'required' => false,
                    'ai' => 'Novedades en desarrollo, alimentación, sueño o vacunación mencionadas.'],
                ['key' => 'growth', 'label' => 'Crecimiento y signos vitales', 'hint' => 'Peso, talla, perímetro cefálico, IMC, percentiles, signos vitales', 'rows' => 2, 'required' => false,
                    'ai' => 'Medidas antropométricas y signos vitales dictados. No calcules ni inventes valores.'],
                ['key' => 'physical_exam', 'label' => 'Examen físico', 'hint' => 'Hallazgos relevantes', 'rows' => 3, 'required' => false,
                    'ai' => 'Hallazgos del examen físico dictados por el profesional.'],
                ['key' => 'assessment', 'label' => 'Impresión diagnóstica', 'hint' => 'Diagnóstico y estado actual', 'rows' => 3, 'required' => 'always',
                    'ai' => 'Impresión diagnóstica y estado actual dichos por el profesional.'],
                ['key' => 'plan', 'label' => 'Plan y recomendaciones', 'hint' => 'Tratamiento, signos de alarma y próximo control', 'rows' => 3, 'required' => 'sign',
                    'ai' => 'Tratamiento, signos de alarma y fecha del próximo control.'],
            ],
            'legacy' => [
                'soap_subjective' => ['evolution', 'development'],
                'soap_objective'  => ['growth', 'physical_exam'],
                'soap_assessment' => ['assessment'],
                'soap_plan'       => ['plan'],
            ],
        ],

        'dental_first' => [
            'label'       => 'Odontología: primera consulta',
            'description' => 'Antecedentes, examen extraoral e intraoral, hallazgos por pieza, diagnóstico y plan de tratamiento.',
            'version'     => 1,
            'fields' => [
                ['key' => 'reason', 'label' => 'Motivo de consulta', 'hint' => 'Qué lo trae y desde cuándo', 'rows' => 2, 'required' => 'sign',
                    'ai' => 'Motivo de consulta del paciente, con su tiempo de evolución si se mencionó.'],
                ['key' => 'medical_history', 'label' => 'Antecedentes médicos y alergias', 'hint' => 'Enfermedades sistémicas, medicamentos, alergias (anestésicos, látex), embarazo', 'rows' => 3, 'required' => false,
                    'ai' => 'Enfermedades sistémicas, medicamentos, alergias y condiciones relevantes mencionadas.'],
                ['key' => 'dental_history', 'label' => 'Antecedentes odontológicos', 'hint' => 'Tratamientos previos, higiene, hábitos, sangrado, bruxismo', 'rows' => 3, 'required' => false,
                    'ai' => 'Tratamientos odontológicos previos, hábitos de higiene y otros hábitos mencionados.'],
                ['key' => 'oral_exam', 'label' => 'Examen extraoral e intraoral', 'hint' => 'Tejidos blandos, ATM, encía y periodonto, oclusión', 'rows' => 4, 'required' => false,
                    'ai' => 'Hallazgos del examen extraoral e intraoral dictados por el profesional.'],
                ['key' => 'teeth', 'label' => 'Hallazgos dentales por pieza', 'hint' => 'Notación FDI: caries, restauraciones, ausencias, movilidad', 'rows' => 4, 'required' => false,
                    'ai' => 'Hallazgos por pieza dental con su número (notación FDI) tal como los dictó el profesional. No asignes piezas que no se nombraron.'],
                ['key' => 'complementary', 'label' => 'Ayudas diagnósticas', 'hint' => 'Radiografías u otros estudios y su interpretación', 'rows' => 2, 'required' => false,
                    'ai' => 'Radiografías u otros estudios solicitados o interpretados, solo si se mencionaron.'],
                ['key' => 'assessment', 'label' => 'Diagnóstico', 'hint' => 'Diagnóstico odontológico', 'rows' => 3, 'required' => 'always',
                    'ai' => 'Diagnóstico odontológico dicho por el profesional.'],
                ['key' => 'plan', 'label' => 'Plan de tratamiento', 'hint' => 'Procedimientos por fases o prioridad, recomendaciones y próxima cita', 'rows' => 4, 'required' => 'sign',
                    'ai' => 'Plan de tratamiento propuesto, su orden o prioridad, recomendaciones y próxima cita.'],
            ],
            'legacy' => [
                'soap_subjective' => ['reason', 'medical_history', 'dental_history'],
                'soap_objective'  => ['oral_exam', 'teeth', 'complementary'],
                'soap_assessment' => ['assessment'],
                'soap_plan'       => ['plan'],
            ],
        ],

        'dental_followup' => [
            'label'       => 'Odontología: procedimiento o control',
            'description' => 'Procedimiento realizado, hallazgos, diagnóstico e indicaciones.',
            'version'     => 1,
            'fields' => [
                ['key' => 'procedure', 'label' => 'Procedimiento realizado', 'hint' => 'Pieza (FDI), técnica, materiales, anestesia', 'rows' => 4, 'required' => 'sign',
                    'ai' => 'Procedimiento realizado: pieza dental (FDI), técnica, materiales y anestesia, solo lo que el profesional dictó.'],
                ['key' => 'findings', 'label' => 'Hallazgos y evolución', 'hint' => 'Cómo va el paciente, hallazgos durante la atención', 'rows' => 3, 'required' => false,
                    'ai' => 'Evolución del paciente y hallazgos durante la atención.'],
                ['key' => 'assessment', 'label' => 'Diagnóstico', 'hint' => 'Diagnóstico odontológico actual', 'rows' => 2, 'required' => 'always',
                    'ai' => 'Diagnóstico odontológico dicho por el profesional.'],
                ['key' => 'plan', 'label' => 'Indicaciones y próxima cita', 'hint' => 'Cuidados posteriores, medicación, control', 'rows' => 3, 'required' => 'sign',
                    'ai' => 'Indicaciones posteriores, medicación y fecha de la próxima cita.'],
            ],
            'legacy' => [
                'soap_subjective' => ['findings'],
                'soap_objective'  => ['procedure'],
                'soap_assessment' => ['assessment'],
                'soap_plan'       => ['plan'],
            ],
        ],

        'epicrisis' => [
            'label'       => 'Epicrisis (resumen de egreso)',
            'description' => 'Resumen al terminar una atención o manejo: ingreso, evolución, diagnósticos de egreso y recomendaciones.',
            'version'     => 1,
            'fields' => [
                ['key' => 'admission', 'label' => 'Resumen de ingreso', 'hint' => 'Motivo, enfermedad actual y hallazgos relevantes al inicio', 'rows' => 4, 'required' => 'sign',
                    'ai' => 'Resumen del motivo de ingreso o inicio de la atención, enfermedad actual y hallazgos relevantes.'],
                ['key' => 'course', 'label' => 'Evolución y manejo', 'hint' => 'Tratamientos, respuesta y complicaciones', 'rows' => 5, 'required' => 'sign',
                    'ai' => 'Evolución, tratamientos realizados, respuesta y complicaciones durante la atención.'],
                ['key' => 'procedures', 'label' => 'Procedimientos y paraclínicos relevantes', 'hint' => 'Procedimientos realizados y resultados importantes', 'rows' => 3, 'required' => false,
                    'ai' => 'Procedimientos y resultados de paraclínicos relevantes mencionados.'],
                ['key' => 'assessment', 'label' => 'Diagnósticos de egreso', 'hint' => 'Principal y relacionados', 'rows' => 3, 'required' => 'always',
                    'ai' => 'Diagnósticos de egreso (principal y relacionados) dichos por el profesional.'],
                ['key' => 'discharge_condition', 'label' => 'Condición al egreso', 'hint' => 'Estado del paciente al terminar la atención', 'rows' => 2, 'required' => 'sign',
                    'ai' => 'Condición y estado del paciente al egreso o cierre de la atención.'],
                ['key' => 'meds_recommendations', 'label' => 'Medicamentos y recomendaciones al egreso', 'hint' => 'Fórmula, cuidados y signos de alarma', 'rows' => 4, 'required' => 'sign',
                    'ai' => 'Medicamentos prescritos al egreso, recomendaciones y signos de alarma.'],
                ['key' => 'follow_up', 'label' => 'Controles y seguimiento', 'hint' => 'Controles, remisiones y fecha', 'rows' => 2, 'required' => false,
                    'ai' => 'Controles, remisiones y fechas de seguimiento.'],
            ],
            'legacy' => [
                'soap_subjective' => ['admission', 'course'],
                'soap_objective'  => ['procedures', 'discharge_condition'],
                'soap_assessment' => ['assessment'],
                'soap_plan'       => ['meds_recommendations', 'follow_up'],
            ],
        ],
    ],

    // Formato sugerido (el médico siempre puede cambiarlo).
    'suggest' => [
        // Formatos por especialidad (nombres en minúsculas y sin tilde). Se usa la primera regla que coincida.
        // 'first' = primera vez del paciente con ese médico; 'followup' = ya hubo atenciones previas.
        'by_specialty' => [
            ['names' => ['psicologia', 'neuropsicologia', 'psicoanalista', 'psicopedagogo'], 'first' => 'dap_first', 'followup' => 'dap_followup'],
            ['names' => ['pediatria'], 'first' => 'pediatric_first', 'followup' => 'pediatric_followup'],
            ['names' => ['odontologia', 'odontopediatria', 'ortodoncista'], 'first' => 'dental_first', 'followup' => 'dental_followup'],
        ],
        // Resto de especialidades.
        'first_visit' => 'first_visit',
        'followup'    => 'soap',
        // La epicrisis nunca se preselecciona: el médico la elige cuando cierra una atención.
    ],
];
