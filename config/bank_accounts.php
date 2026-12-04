<?php

/**
 * latam-fase4c: reglas de la cuenta donde se paga a médicos y clínicas, por país.
 * Colombia conserva exactamente las reglas de siempre (CC/NIT/CE, solo dígitos). Los demás países usan «default».
 * Los tipos de documento por país se afinan aquí cuando se abra cada uno (no hace falta tocar el código).
 */
return [

    'countries' => [
        'CO' => [
            'id_types' => ['CC' => 'Cédula de ciudadanía', 'NIT' => 'NIT', 'CE' => 'Cédula de extranjería'],
        ],
    ],

    'default' => [
        'id_types' => [
            'CIP'  => 'Cédula o documento de identidad',
            'PAS'  => 'Pasaporte',
            'RUC'  => 'RUC / registro tributario',
            'OTRO' => 'Otro documento',
        ],
        // Largo (solo letras y números) del número de cuenta y del documento del titular.
        'account_length' => [4, 34],
        'holder_length'  => [4, 20],
    ],
];
