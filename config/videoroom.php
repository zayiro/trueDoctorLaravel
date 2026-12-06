<?php

/*
 * Salas de videollamada de telemedicina.
 *
 * Toda la lógica vive en App\Services\Video\VideoRoomService; cada proveedor (Zoom Video SDK hoy, otro mañana)
 * es un adaptador que cumple App\Services\Video\Contracts\VideoProvider. Para agregar uno: crear la clase,
 * añadirla aquí y elegirla en la tabla video_provider_settings (columna provider). Nada más cambia.
 * (zoom-limpio: ya no existe el camino de las reuniones clásicas de Zoom.)
 */
return [
    'providers' => [
        'zoom_video_sdk' => \App\Services\Video\Providers\ZoomVideoSdkProvider::class,
    ],

    // Proveedor si la tabla de ajustes no responde.
    'default' => 'zoom_video_sdk',
];
