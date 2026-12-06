<?php

/*
 * Zoom Video SDK (salas por sesión: sin anfitrión ni licencia, sin límite de consultas simultáneas).
 * Las credenciales se crean en Zoom Marketplace → Build App → Video SDK, y se guardan SOLO en .env.
 * El proveedor activo NO se elige aquí: está en la tabla video_provider_settings (columna provider).
 */
return [
    'key'                  => env('ZOOM_VIDEO_SDK_KEY'),
    'secret'               => env('ZOOM_VIDEO_SDK_SECRET'),
    // Secret Token de los webhooks de la app Video SDK (Feature → Event Subscriptions). Es distinto al de la app de reuniones.
    'webhook_secret_token' => env('ZOOM_VIDEO_WEBHOOK_SECRET_TOKEN'),
    // Vigencia del token de ingreso a la sala (segundos). Zoom exige entre 1800 y 172800 (48 h).
    'token_ttl'            => 14400,
];
