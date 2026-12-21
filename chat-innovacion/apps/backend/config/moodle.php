<?php

$instancias = json_decode((string) env('MOODLE_INSTANCES', '{}'), true);

return [
    // Mapa configurado por operaciones: clave estable => URL base HTTPS autorizada.
    'instances' => is_array($instancias) ? $instancias : [],
    'connect_timeout' => (int) env('MOODLE_CONNECT_TIMEOUT', 10),
    'timeout' => (int) env('MOODLE_TIMEOUT', 30),
];
