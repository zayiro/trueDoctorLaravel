<?php

// galeria-video: límites de la galería (fotos y videos). No depende del .env.
// El tope por plan está en la tabla plans (max_gallery_files y max_gallery_videos); los de "respaldo" solo se usan si el plan no los tiene cargados.
return [
    // Formatos, pesos y archivos por subida: config/media.php.

    // RESPALDO por plan (si plans.max_gallery_files / max_gallery_videos está vacío).
    'free_max_files' => 5,
    'paid_max_files' => 20,
    'max_videos'     => 2,
];
