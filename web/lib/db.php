<?php
// ÚNICA conexión a la base de datos de la web (PDO). Todas las páginas usan db().
// Sin config.local.php: SQLite en datos/feria.sqlite (para trabajar en local).
// En el servidor: MySQL. Copia config.local.example.php como config.local.php y rellena DB_DSN, DB_USUARIO y DB_CLAVE.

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

    if (!defined("DB_DSN") && !defined("DB_RUTA") && is_file(RAIZ_WEB . "/config.local.php")) {
        // Un config.local.php sin constantes (p. ej. el formato antiguo de array) dejaría la web en SQLite sin avisar.
        throw new RuntimeException("config.local.php no define DB_DSN, DB_USUARIO y DB_CLAVE: míralo con config.local.example.php.");
    }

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

/**
 * ¿Se puede usar la base de datos? Prueba db() una sola vez por petición. Si falla, apunta el motivo en el
 * registro de errores del servidor (error_log) y devuelve false, SIN enseñar nada al visitante.
 * Las páginas públicas lo usan para seguir funcionando con los datos de archivos.
 */
function bd_disponible(): bool
{
    static $estado = null;
    if ($estado !== null) {
        return $estado;
    }
    try {
        db();
        return $estado = true;
    } catch (Throwable $e) {
        error_log("feria: base de datos no disponible (" . get_class($e) . "): " . $e->getMessage());
        return $estado = false;
    }
}

/** Aviso amable cuando algo necesita la base de datos y no está disponible. */
const AVISO_SIN_BD = "El registro, el acceso y la votación no están disponibles en este momento. Inténtalo de nuevo en unos minutos: el resto de la feria funciona con normalidad.";

/** true si la conexión es SQLite (para las pocas consultas que cambian entre motores). */
function db_es_sqlite(): bool
{
    return db()->getAttribute(PDO::ATTR_DRIVER_NAME) === "sqlite";
}
