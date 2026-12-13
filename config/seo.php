<?php

/**
 * Textos de buscadores (título y descripción) de la home y del buscador. Valores de arranque: si en la tabla `settings`
 * existe la llave con el mismo nombre (con prefijo «seo_»), esa manda. Máximos que recomienda Google: título ~60, descripción ~160.
 * En las plantillas, {specialty} se reemplaza por el nombre de la especialidad.
 */
return [
    'defaults' => [
        'home_title'              => 'OpenDoctor | Citas médicas en línea y presenciales',
        'home_description'        => 'Encuentra médicos verificados y agenda tu cita virtual o presencial en minutos. Telemedicina e historias clínicas electrónicas para profesionales.',
        'search_title'            => 'Buscar médicos y agendar cita en línea | OpenDoctor',
        'search_description'      => 'Busca médicos por especialidad, ciudad o síntoma y agenda tu cita en línea. Telemedicina y consulta presencial en Colombia.',
        'search_title_specialty'  => 'Citas con especialistas en {specialty} | OpenDoctor',
        'search_title_specialty_short' => '{specialty} | OpenDoctor', // si la plantilla anterior pasa de 60 caracteres
        'search_description_specialty' => 'Encuentra especialistas en {specialty} y agenda tu cita médica en línea. Telemedicina y consulta presencial en Colombia.',
    ],
];
