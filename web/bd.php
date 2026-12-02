<?php

function conectarBD(): PDO
{
    $archivo = __DIR__ . '/config.local.php';
    if (!is_file($archivo)) {
        throw new RuntimeException('Falta config.local.php.');
    }

    $config = require $archivo;
    $dsn = "mysql:host={$config['host']};port={$config['port']};dbname={$config['database']};charset=utf8mb4";

    return new PDO($dsn, $config['user'], $config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
}