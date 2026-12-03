<?php
// Los logos y vídeos publicados son públicos. Los pendientes los revisan su empresa y el equipo administrador.
require_once __DIR__ . "/lib/subidas.php";
require_once __DIR__ . "/lib/auth.php";

$id = is_string($_GET["id"] ?? null) ? $_GET["id"] : "";
$ruta = subida_ruta($id);
$ext = pathinfo($id, PATHINFO_EXTENSION);
if ($ruta !== null) {
    if ($ext === "mp4") {
        $st = db()->prepare("SELECT v.aprobado, c.usuario_id FROM videos v JOIN centros c ON c.id = v.centro_id WHERE v.ruta = ?");
        $st->execute([$id]);
        $video = $st->fetch();
        if (!$video) {
            $ruta = null;
        } elseif ((int) $video["aprobado"] !== 1) {
            $u = usuario_actual();
            if (!$u || ($u["rol"] !== "admin" && ($u["rol"] !== "empresa" || (int)$u["id"] !== (int)$video["usuario_id"]))) {
                $ruta = null;
            }
        }
    } else {
        $st = db()->prepare("SELECT 1 FROM centros WHERE logo = ?");
        $st->execute([$id]);
        if (!$st->fetchColumn()) {
            $ruta = null;
        }
    }
}
if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}
header("Cache-Control: private, no-store");
if ($ruta === null) {
    http_response_code(404);
    header("Content-Type: text/plain; charset=UTF-8");
    echo "Archivo no encontrado.";
    exit;
}

$tam = filesize($ruta);
header("Content-Type: " . SUBIDAS_CONTENT_TYPE[$ext]);
header("X-Content-Type-Options: nosniff");
header("Content-Disposition: inline; filename=\"" . $id . "\"");
header("Content-Security-Policy: default-src 'none'; sandbox");
header("Accept-Ranges: bytes");

// Rango simple (bytes=inicio-fin) para poder saltar dentro de los vídeos
$inicio = 0;
$fin = $tam - 1;
if (isset($_SERVER["HTTP_RANGE"]) && preg_match('/^bytes=(\d*)-(\d*)$/', $_SERVER["HTTP_RANGE"], $m)) {
    if ($m[1] === "" && $m[2] !== "") {          // últimos N bytes
        $inicio = max(0, $tam - (int) $m[2]);
    } else {
        $inicio = (int) $m[1];
        if ($m[2] !== "") {
            $fin = min((int) $m[2], $tam - 1);
        }
    }
    if ($inicio > $fin || $inicio >= $tam) {
        http_response_code(416);
        header("Content-Range: bytes */" . $tam);
        exit;
    }
    http_response_code(206);
    header("Content-Range: bytes $inicio-$fin/$tam");
}
$largo = $fin - $inicio + 1;
header("Content-Length: " . $largo);
if ($_SERVER["REQUEST_METHOD"] === "HEAD") {
    exit;
}

$f = fopen($ruta, "rb");
fseek($f, $inicio);
while ($largo > 0 && !feof($f)) {
    $trozo = fread($f, min(65536, $largo));
    if ($trozo === false || $trozo === "") {
        break;
    }
    echo $trozo;
    $largo -= strlen($trozo);
}
fclose($f);
