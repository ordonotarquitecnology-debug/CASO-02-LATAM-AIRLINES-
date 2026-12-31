<?php

declare(strict_types=1);

$config = require __DIR__ . '/../config/config.php';
$servidor = preg_replace('/dbname=[^;]+;?/', '', $config['dsn']);
$pdo = new PDO($servidor, $config['usuario'], $config['clave'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec('CREATE DATABASE IF NOT EXISTS latam_caso02 CHARACTER SET utf8mb4');
$pdo->exec('USE latam_caso02');
$pdo->exec("SET time_zone = '-05:00'");

foreach (['esquema', 'semillas'] as $archivo) {
    $consulta = $pdo->query(file_get_contents(__DIR__ . "/../sql/$archivo.sql"));
    // recorre todos los resultados para detectar errores intermedios
    while ($consulta->nextRowset()) {
    }
}

echo "datos iniciales restaurados\n";
