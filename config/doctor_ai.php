<?php

/*
|--------------------------------------------------------------------------
| Asistente clínico IA para el médico (chatmed) — configuración base
|--------------------------------------------------------------------------
| Los valores de "defaults" son los de arranque: el admin los cambia desde
| "Chat IA médicos" y quedan en la tabla `settings` (grupo doctor_ai).
| Nace APAGADO (doctor_ai_enabled = 0): se enciende desde el admin.
| Las claves de API NO van aquí: siguen en .env / config/services.php.
*/

return [

    // Los modelos que el admin puede elegir salen de config/ai_models.php (los marcados con 'doctor_ai').
    // Turnos de la conversación que se reenvían a la IA (acota el costo de una cita larga).
    'history_messages' => 12,

    // Valores de arranque (clave en `settings` => valor).
    'defaults' => [
        'doctor_ai_enabled'           => 0,     // 0 = apagado, 1 = encendido
        'doctor_ai_max_messages_free' => 10,    // preguntas por cita con plan gratuito
        'doctor_ai_max_messages_paid' => 50,    // preguntas por cita con plan de pago (o clínica de pago)
        'doctor_ai_max_chars'         => 600,   // largo máximo de cada pregunta
        'doctor_ai_max_reply_words'   => 200,   // largo aproximado de cada respuesta
        'doctor_ai_offtopic_limit'    => 3,     // mensajes fuera de tema antes del aviso firme
        'doctor_ai_daily_cap'         => 300,   // freno de abuso: preguntas por médico por día (0 = sin tope)
        'doctor_ai_purge_minutes'     => 10,    // minutos tras el fin de la cita para borrar el contenido
        'doctor_ai_send_specialty'    => 1,     // 1 = la especialidad del médico viaja al prompt
        'doctor_ai_model'             => 'claude-sonnet-5-5',
        'doctor_ai_model_fallback'    => 'gpt-4o',

        // Instrucciones del asistente editables desde el admin (el marco, el contexto regional y los LÍMITES son fijos en DoctorAiText).
        // Si un texto queda vacío en el admin, se usa este original. En «Cómo respondes», __PALABRAS__ es el máximo de palabras de «Límites».
        'doctor_ai_prompt_max_chars' => 2000,   // tope de caracteres de cada texto editable
        'doctor_ai_prompt_extra' => '',
        'doctor_ai_prompt_what' => <<<'TXT'
        - Medicamentos: para qué se usan, mecanismo en una frase, dosis habituales (adultos y pediatría cuando lo pida), contraindicaciones, interacciones, embarazo y lactancia, ajustes por función renal o hepática y alternativas.
        - Diagnóstico diferencial: dado el cuadro que describe el médico, qué más considerar, qué señales de alarma descartar y qué estudios podrían ayudar.
        - Contraste de su hipótesis: si el médico plantea una, evalúala con honestidad: qué la apoya, qué no encaja y qué alternativas conviene tener presentes. No le des la razón por cortesía.
        - Conductas y guías habituales, aclarando que pueden variar según la guía y el país.
        TXT,
        'doctor_ai_prompt_how' => <<<'TXT'
        - Al grano, en español profesional y cercano. Máximo __PALABRAS__ palabras. Listas cortas solo cuando ayuden; sin encabezados largos.
        - Usa el principio activo (denominación común). Los nombres comerciales solo como ejemplo y recordando que su disponibilidad varía: que verifique en el vademécum local.
        - Si un dato depende de edad, peso, función renal u otra condición que no te dijo, dilo y da el rango con esa condición o pregúntalo.
        - Marca la incertidumbre. Si no estás seguro de una dosis, interacción o norma, dilo con claridad y recomienda verificarla en la fuente oficial. Nunca inventes dosis, presentaciones, estudios ni citas.
        - Si el cuadro descrito sugiere urgencia, dilo primero, en una línea.
        TXT,
    ],
];
