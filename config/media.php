<?php

// publicaciones-base: especificaciones de las fotos y videos que se suben (galería y publicaciones). No depende del .env.
// Los topes por plan están en la tabla plans; aquí solo lo que es igual para todos.
return [
    // Foto: tamaño máximo en KB (5120 = 5 MB).
    'image_max_kb'   => 5120,

    // Video: tamaño máximo en MB.
    'video_max_mb'   => 30,

    // Archivos por subida.
    'max_per_upload' => 10,
];
