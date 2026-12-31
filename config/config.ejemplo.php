<?php

declare(strict_types=1);

return [
    'dsn' => getenv('DB_DSN') ?: 'mysql:host=127.0.0.1;port=3306;dbname=latam_caso02;charset=utf8mb4',
    'usuario' => getenv('DB_USUARIO') ?: 'latam',
    'clave' => getenv('DB_CLAVE') ?: 'latam_local',
    // solo para la prueba p05
    'simular_fallo' => getenv('SIMULAR_FALLO') === '1',
];
