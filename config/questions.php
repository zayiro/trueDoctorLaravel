<?php

/**
 * Preguntas y respuestas (pacientes preguntan, médicos responden). Valores de arranque: lo que se edita desde
 * Administración → «Preguntas y respuestas» se guarda en la tabla `settings` (grupo `questions`) y manda sobre esto.
 */
return [
    // Versión de los textos legales que acepta quien pregunta (se guarda con cada pregunta).
    'terms_version' => '2026-12-v1',

    'defaults' => [
        'questions_enabled'          => '0',        // la sección nace apagada
        'questions_min_chars'        => '30',
        'questions_max_chars'        => '800',
        'questions_unverified_hours' => '24',       // horas para confirmar el correo; pasado el plazo la pregunta se borra
        'questions_email_per_day'    => '3',        // preguntas por correo en 24 h
        'questions_ip_per_hour'      => '6',        // preguntas por conexión en 1 h
        'questions_resend_minutes'   => '5',        // espera mínima entre reenvíos del correo de confirmación
        'questions_resend_max'       => '3',        // reenvíos máximos por pregunta
        'questions_followup_days'    => '7, 15, 30', // días (desde que confirmó) de los correos de seguimiento autorizados
        'questions_followup_enabled' => '0',   // 0 = no se envía ningún correo de seguimiento (interruptor); 1 = se envían
        'questions_followup_keep_days' => '90', // días que se guarda el registro de quien terminó la secuencia o se dio de baja, antes de borrarlo

        // Revisión automática (fase 2)
        'questions_auto_mode'        => '0',        // 0 = la IA solo sugiere y todo pasa por la cola; 1 = aprueba/rechaza lo claro
        'questions_review_sensitive' => '1',        // 1 = los temas sensibles (salud mental, sexual…) pasan siempre por la cola
        'questions_ai_model'         => 'claude-haiku-5-5',
        'questions_ai_model_fallback' => 'gpt-4o',  // 'none' = sin respaldo
        'questions_rejected_retention_days' => '30', // días que se guarda una pregunta rechazada o vencida antes de borrarla

        // Instrucciones adicionales del filtro de IA (se editan en Administración → Preguntas y respuestas; vacío = ninguna)
        'questions_prompt_max_chars' => '1000',
        'questions_prompt_extra'     => '',

        // Respuestas de los médicos (fase 3)
        'questions_answer_min_chars'   => '80',
        'questions_answer_max_chars'   => '3000',
        'questions_max_answers'        => '5',      // respuestas publicadas por pregunta
        'questions_notify_window_hours' => '48',    // desde el primer aviso: las demás respuestas se resumen en UN correo y se borra el correo de quien preguntó
        'questions_unanswered_days'    => '30',     // sin ninguna respuesta tras estos días: la pregunta vence y se borra su correo

        // Páginas públicas (fase 3b)
        'questions_public_per_page'    => '12',    // preguntas por página en el listado público
        'questions_public_side_max'    => '6',     // preguntas «recientes» bajo el formulario y «otras preguntas» en cada página
    ],
];
