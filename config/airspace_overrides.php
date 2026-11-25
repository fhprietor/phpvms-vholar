<?php

/**
 * Correcciones de espacios aereos de Colombia mientras NavData no se arregle.
 *
 * Fuente de verdad: AIP Colombia, ENR 5.1 (tabla de zonas prohibidas,
 * restringidas y peligrosas) y las cartas ENR 5.1-x. Cada entrada se aplica
 * cuando el nombre del area empieza por la clave.
 *
 *  - center/radius_nm: sustituye la geometria por un circulo oficial.
 *  - lower/upper: sustituye los limites verticales (texto que usa el informe).
 *
 * Validacion completa y diferencias: docs/navdata/VALIDACION-ESPACIOS-CO.md
 */
return [
    // Geometria: el AIP la define como circulo de 3 NM en 032730N/0763000W;
    // NavData la centra en 032407N/0762420W (la referencia "CLO 210"), 6,5 NM off.
    'SKP32' => [
        'center'    => [3.4583333, -76.5000000],
        'radius_nm' => 3.0,
    ],

    // Limites verticales (AIP ENR 5.1):
    'SKR11' => ['lower' => '9000 FT AMSL', 'upper' => 'FL190'],   // NavData: GND / FL999
    'SKR9'  => ['lower' => 'GND',          'upper' => '11500 FT AMSL'], // NavData: 8500
    'SKP35' => ['lower' => 'GND',          'upper' => '12000 FT AMSL'], // NavData: 11000
    'SKD36' => ['lower' => 'GND',          'upper' => '10000 FT AGL'],  // NavData: 1000
];
