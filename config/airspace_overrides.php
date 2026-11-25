<?php

/**
 * Correcciones de espacios aereos sobre los datos de NavData.
 *
 * Mecanismo temporal: cada entrada se aplica cuando el nombre del area empieza
 * por la clave.
 *
 *  - center/radius_nm: sustituye la geometria por un circulo oficial.
 *  - lower/upper: sustituye los limites verticales.
 *
 * VACIO desde el 2026-11-25: NavData corrigio SKP32 y los limites de SKR11,
 * SKR9, SKP35 y SKD36, y verifico SKP30/SKP31/SKR19/SKR25/SKR39 contra carta.
 * Se mantiene el fichero para futuras correcciones de otros paises.
 *
 * Validacion: php artisan phpvms:airspace-validate
 * Historico: docs/navdata/VALIDACION-ESPACIOS-CO.md
 */
return [];
