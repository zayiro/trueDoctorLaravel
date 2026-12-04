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

    // Modelos que el admin puede elegir (valor guardado => datos).
    'models' => [
        'claude-sonnet-5-5' => ['label' => 'Claude Sonnet 5.5 (Anthropic)', 'provider' => 'anthropic'],
        'claude-haiku-5-5'  => ['label' => 'Claude Haiku 5.5 (Anthropic · económico)', 'provider' => 'anthropic'],
        'gpt-4o'            => ['label' => 'GPT-4o (OpenAI)', 'provider' => 'openai'],
    ],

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
    ],
];
