<?php

/**
 * Avisos del administrador a usuarios (correo + notificación). Valores de arranque: si en la tabla `settings` existe la llave
 * «admin_messages_<clave>», esa manda (se edita en Administración → Avisos → Ajustes de envío).
 */
return [
    'defaults' => [
        'per_minute'  => 60,    // correos que se envían por minuto en un aviso masivo (para no ahogar al proveedor de correo)
        'subject_max' => 120,
        'body_max'    => 2000,
    ],
];
