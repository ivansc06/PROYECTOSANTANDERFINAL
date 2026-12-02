<?php
// Conexión única a la base de datos (PDO).
// Por defecto SQLite en datos/feria.sqlite (fuera de web/). Para MySQL, copia
// web/config.local.example.php a web/config.local.php y rellena DB_DSN, DB_USUARIO y DB_CLAVE.

require_once __DIR__ . "/nucleo.php";
require_once __DIR__ . "/esquema.php";

/** Ruta del archivo SQLite: DB_RUTA, o la variable de entorno FERIA_DB_RUTA, o datos/feria.sqlite. */
function db_ruta_sqlite(): string
{
    if (defined("DB_RUTA") && DB_RUTA !== "") {
        return comprobar_archivo_privado(DB_RUTA);
    }
    $entorno = getenv("FERIA_DB_RUTA");
    if ($entorno) {
        return comprobar_archivo_privado($entorno);
    }
    return comprobar_archivo_privado(carpeta_privada("datos") . "/feria.sqlite");
}

/**
 * Devuelve siempre la misma conexión PDO. La primera vez crea las tablas que falten.
 * Errores como excepciones, filas como arrays asociativos y consultas preparadas reales.
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $opciones = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    if (defined("DB_DSN") && DB_DSN !== "") {
        if (strpos(DB_DSN, "mysql:") !== 0) {
            throw new RuntimeException("Para SQLite configura DB_RUTA. DB_DSN se reserva a MySQL.");
        }
        $conexion = new PDO(DB_DSN, defined("DB_USUARIO") ? DB_USUARIO : null, defined("DB_CLAVE") ? DB_CLAVE : null, $opciones);
    } else {
        $ruta = db_ruta_sqlite();
        $conexion = new PDO("sqlite:" . $ruta, null, null, $opciones + [PDO::ATTR_TIMEOUT => 5]);
        $conexion->exec("PRAGMA foreign_keys = ON");
        $conexion->exec("PRAGMA busy_timeout = 5000");
    }

    if (version_instalada($conexion) < ESQUEMA_VERSION) {
        migrar($conexion);
    }
    $pdo = $conexion;
    return $pdo;
}

/** true si la conexión es SQLite (para las pocas consultas que cambian entre motores). */
function db_es_sqlite(): bool
{
    return db()->getAttribute(PDO::ATTR_DRIVER_NAME) === "sqlite";
}
