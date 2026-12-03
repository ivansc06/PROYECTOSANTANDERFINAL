<?php
// Utilidades comunes de la capa de datos: hora de la feria, carpetas privadas y salida segura.

require_once __DIR__ . "/mb-compat.php";   // funciones mb_* si el servidor no tiene mbstring

const FERIA_ZONA = "Europe/Madrid";
const RAIZ_WEB = __DIR__ . "/..";          // carpeta web/ (en el servidor, la raíz del sitio)
const RAIZ_REPO = __DIR__ . "/../..";      // carpeta que contiene web/

if (is_file(RAIZ_WEB . "/config.local.php")) {
    require_once RAIZ_WEB . "/config.local.php";
}

/**
 * Carpeta privada (datos, subidas) al lado de web/, nunca dentro de ella.
 * Si el servidor sirve la carpeta del repositorio, un .htaccess impide el acceso directo.
 */
function carpeta_privada(string $nombre, bool $crear = false): string
{
    if (!preg_match('/^[a-z0-9_-]+$/', $nombre)) {
        throw new InvalidArgumentException("Nombre de carpeta privada no válido.");
    }
    // En el servidor la web vive en la raíz (/var/www/Grupo8) y la carpeta de arriba puede no ser escribible:
    // DIR_PRIVADO (en config.local.php) permite elegir otra.
    $base = defined("DIR_PRIVADO") && DIR_PRIVADO !== "" ? rtrim(DIR_PRIVADO, "/\\") : RAIZ_REPO;
    $ruta = $base . "/" . $nombre;
    if ($crear || $nombre === "datos") {
        if (!is_dir($ruta) && !@mkdir($ruta, 0775, true) && !is_dir($ruta)) {
            throw new RuntimeException("No se puede crear la carpeta privada «$nombre».");
        }
        $bloqueo = $ruta . "/.htaccess";
        if (!is_file($bloqueo)) {
            @file_put_contents($bloqueo, "Require all denied\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n");
        }
    }
    return $ruta;
}

/** Comprueba que un archivo (p. ej. la base SQLite) no está dentro de web/ y que su carpeta existe. */
function comprobar_archivo_privado(string $ruta): string
{
    $carpeta = dirname($ruta);
    if (!is_dir($carpeta) && !@mkdir($carpeta, 0775, true) && !is_dir($carpeta)) {
        throw new RuntimeException("No existe la carpeta de «" . basename($ruta) . "» y no se puede crear.");
    }
    $web = realpath(RAIZ_WEB);
    $real = realpath($carpeta);
    if ($web !== false && $real !== false && ($real === $web || str_starts_with($real, $web . DIRECTORY_SEPARATOR))) {
        throw new RuntimeException("El archivo privado no puede estar dentro de web/.");
    }
    return $ruta;
}

/** Fecha y hora actual en Madrid, formato "AAAA-MM-DD HH:MM:SS". */
function ahora(): string
{
    return (new DateTimeImmutable("now", new DateTimeZone(FERIA_ZONA)))->format("Y-m-d H:i:s");
}

/** Escapa texto para meterlo en HTML (también dentro de atributos). */
function h($texto): string
{
    return htmlspecialchars((string) $texto, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
}
