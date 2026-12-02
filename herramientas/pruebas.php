<?php
// Pruebas automáticas de la capa de datos (votos, centros, registro y login).
// Uso: C:\xampp\php\php.exe herramientas/pruebas.php
// Usa una base SQLite temporal (se borra al terminar). No toca datos reales ni config.local.php.

if (PHP_SAPI !== "cli") {
    exit("Solo se ejecuta desde la línea de comandos.\n");
}

$tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . "feria_pruebas_" . bin2hex(random_bytes(4)) . ".sqlite";
define("DB_RUTA", $tmp); // antes de cargar nucleo.php para que db.php use esta ruta

ob_start(); // todo se acumula en el búfer: así la sesión de login() no choca con la salida ya enviada
require_once __DIR__ . "/../web/lib/auth.php";
require_once __DIR__ . "/../web/lib/consultas.php";

if (defined("DB_DSN") && DB_DSN !== "") {
    exit("ABORTADO: config.local.php define DB_DSN (MySQL); no se prueba contra una base real.\n");
}

$ok = 0;
$fallos = 0;
$esperados = 0;

function prueba(string $nombre, bool $condicion, string $detalle = "", bool $fallo_esperado = false): void
{
    global $ok, $fallos, $esperados;
    if ($condicion) {
        $ok++;
        echo "OK     $nombre\n";
    } elseif ($fallo_esperado) {
        $esperados++;
        echo "FALLO ESPERADO  $nombre" . ($detalle ? " ($detalle)" : "") . "\n";
    } else {
        $fallos++;
        echo "FALLO  $nombre" . ($detalle ? " ($detalle)" : "") . "\n";
    }
}

function limpiar(string $ruta): void
{
    foreach ([$ruta, $ruta . "-wal", $ruta . "-shm", $ruta . "-journal"] as $f) {
        if (is_file($f)) {
            @unlink($f);
        }
    }
}
register_shutdown_function(fn() => limpiar($GLOBALS["tmp"]));

try {
    $pdo = db();
    $clave = "clave-de-prueba-123";
    $centros = $pdo->query("SELECT id FROM centros ORDER BY id LIMIT 2")->fetchAll(PDO::FETCH_COLUMN);
    [$c1, $c2] = [(int) $centros[0], (int) $centros[1]];

    $cuenta = function (string $email, string $rol, bool $verificado) use ($clave): int {
        $r = crear_cuenta($email, $clave, $rol, null, true, $verificado, ahora());
        if (!$r["ok"]) {
            throw new RuntimeException("No se pudo crear $email: " . json_encode($r["errores"]));
        }
        return $r["id"];
    };

    /* 1. Voto duplicado y categorías distintas */
    ajuste_guardar("votacion_abierta", "1");
    $v = $cuenta("votante@prueba.test", "visitante", true);
    prueba("Primer voto en 'mejor-stand' es OK", votar($v, $c1, "mejor-stand") === VOTO_OK);
    prueba("Segundo voto en la misma categoría es duplicado", votar($v, $c2, "mejor-stand") === VOTO_DUPLICADO);
    prueba("Mismo centro, misma categoría también es duplicado", votar($v, $c1, "mejor-stand") === VOTO_DUPLICADO);
    prueba("Voto en otra categoría ('innovador') es OK", votar($v, $c2, "innovador") === VOTO_OK);
    $nVotos = (int) $pdo->query("SELECT COUNT(*) FROM votos WHERE usuario_id = $v")->fetchColumn();
    prueba("Quedan exactamente 2 votos guardados", $nVotos === 2, "hay $nVotos");
    prueba("Categoría inexistente se rechaza", votar($v, $c1, "no-existe") === VOTO_CATEGORIA_INVALIDA);
    prueba("Centro inexistente se rechaza", votar($v, 99999, "publico") === VOTO_CENTRO_INVALIDO);

    /* 2. Votación cerrada */
    $v2 = $cuenta("votante2@prueba.test", "visitante", true);
    ajuste_guardar("votacion_abierta", "0");
    prueba("Con la votación cerrada ('0') no se puede votar", votar($v2, $c1, "publico") === VOTO_CERRADA);
    ajuste_guardar("votacion_abierta", "cerrada");
    prueba("Con la votación 'cerrada' no se puede votar", votar($v2, $c1, "publico") === VOTO_CERRADA);
    ajuste_guardar("votacion_abierta", "1");
    ajuste_guardar("votacion_fin", "2000-01-01 00:00:00");
    prueba("Pasada la fecha de fin no se puede votar", votar($v2, $c1, "publico") === VOTO_CERRADA);
    ajuste_guardar("votacion_fin", "");
    ajuste_guardar("votacion_inicio", "2999-01-01 00:00:00");
    prueba("Antes de la fecha de inicio no se puede votar", votar($v2, $c1, "publico") === VOTO_CERRADA);
    ajuste_guardar("votacion_inicio", "");
    prueba("Reabierta, el voto vuelve a funcionar", votar($v2, $c1, "publico") === VOTO_OK);

    /* 3. Cuenta sin verificar y roles que no votan */
    $nv = $cuenta("sinverificar@prueba.test", "visitante", false);
    $res = votar($nv, $c1, "publico");
    prueba("Cuenta no verificada no puede votar", $res === VOTO_NO_VERIFICADO, "devuelve '$res'");
    $emp = $cuenta("empresa-vota@prueba.test", "empresa", true);
    prueba("Una empresa no puede votar", votar($emp, $c1, "publico") === VOTO_NO_PERMITIDO);
    prueba("Usuario inexistente no puede votar", votar(99999, $c1, "publico") === VOTO_NO_PERMITIDO);

    /* 4. Edición de centros por empresas */
    $eA = $cuenta("empresa-a@prueba.test", "empresa", true);
    $eB = $cuenta("empresa-b@prueba.test", "empresa", true);
    $pdo->prepare("INSERT INTO centros (usuario_id, nombre, ejemplo) VALUES (?, 'Centro A real', 0)")->execute([$eA]);
    $cA = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO centros (usuario_id, nombre, ejemplo) VALUES (?, 'Centro B real', 0)")->execute([$eB]);
    $cB = (int) $pdo->lastInsertId();

    $r = centro_actualizar($cB, $eA, ["descripcion" => "intento ajeno"]);
    prueba("Empresa A no puede editar el centro de B", $r["ok"] === false);
    prueba("El centro de B no cambió", centro_por_id($cB)["descripcion"] !== "intento ajeno");
    $r = centro_actualizar($cA, $eA, ["descripcion" => "mi descripción"]);
    prueba("Empresa A sí puede editar su centro", $r["ok"] === true);
    prueba("El cambio de A se guardó", centro_por_id($cA)["descripcion"] === "mi descripción");
    $r = centro_actualizar($cA, $eB, ["nombre" => "Robado"]);
    prueba("Empresa B no puede editar el centro de A", $r["ok"] === false && centro_por_id($cA)["nombre"] === "Centro A real");
    $r = centro_actualizar($cA, $eA, ["nombre" => "", "web" => "javascript:alert(1)"]);
    prueba("Datos inválidos (nombre vacío, web no http) se rechazan", $r["ok"] === false && isset($r["errores"]["nombre"], $r["errores"]["web"]));
    $r = centro_actualizar($cA, $eA, ["usuario_id" => $eB, "ejemplo" => 1]);
    $fila = centro_por_id($cA);
    prueba("No se puede cambiar usuario_id/ejemplo por mass assignment", (int) $fila["usuario_id"] === $eA && (int) $fila["ejemplo"] === 0);

    /* 5. Registro y login */
    $r = registrar("nuevo@prueba.test", $clave, null, "Nuevo", true);
    prueba("Registro sin casilla de 14 años se rechaza", $r["ok"] === false && isset($r["errores"]["mayor14"]));
    $r = registrar("nuevo@prueba.test", $clave, "0", "Nuevo", true);
    prueba("Registro con casilla '0' se rechaza", $r["ok"] === false && isset($r["errores"]["mayor14"]));
    $n = (int) $pdo->query("SELECT COUNT(*) FROM usuarios WHERE email = 'nuevo@prueba.test'")->fetchColumn();
    prueba("El registro rechazado no crea cuenta", $n === 0);
    $r = registrar("nuevo@prueba.test", $clave, "on", "Nuevo", false);
    prueba("Registro sin consentimiento se rechaza", $r["ok"] === false && isset($r["errores"]["privacidad"]));
    $r = registrar("nuevo@prueba.test", "corta", "on", "Nuevo", true);
    prueba("Registro con clave corta se rechaza", $r["ok"] === false && isset($r["errores"]["clave"]));
    $r = registrar("nuevo@prueba.test", $clave, "on", "Nuevo", true);
    prueba("Registro correcto crea la cuenta", $r["ok"] === true);
    $fila = $pdo->query("SELECT rol, verificado FROM usuarios WHERE email = 'nuevo@prueba.test'")->fetch();
    prueba("La cuenta registrada es visitante y NO verificada", $fila && $fila["rol"] === "visitante" && (int) $fila["verificado"] === 0);

    $ip = "10.0.0.1";
    $r = login("votante@prueba.test", "clave-mala-123456", $ip);
    prueba("Login con clave mala falla", $r["ok"] === false && $r["error"] === MSG_LOGIN_MAL);
    $r = login("noexiste@prueba.test", $clave, $ip);
    prueba("Login con email inexistente falla con el mismo mensaje", $r["ok"] === false && $r["error"] === MSG_LOGIN_MAL);
    // 2 fallos hechos para el email 'votante'; completamos hasta el máximo
    $r = null;
    for ($i = 0; $i < INTENTOS_MAX_EMAIL; $i++) {
        $r = login("limite@prueba.test", "clave-mala-123456", "10.0.1.$i");
    }
    $bloqueado = login("limite@prueba.test", $clave, "10.0.2.1");
    prueba("Tras " . INTENTOS_MAX_EMAIL . " fallos el limitador bloquea ese email (aunque cambie la IP)", $bloqueado["ok"] === false && $bloqueado["error"] === MSG_BLOQUEADO);
    $previo = login("votante2@prueba.test", "clave-mala-123456", "10.0.3.1");
    prueba("El bloqueo de un email no afecta a otro", $previo["error"] === MSG_LOGIN_MAL);
    for ($i = 0; $i < INTENTOS_MAX_IP; $i++) {
        login("ip$i@prueba.test", "clave-mala-123456", "10.0.9.9");
    }
    $r = login("votante@prueba.test", $clave, "10.0.9.9");
    prueba("Tras " . INTENTOS_MAX_IP . " fallos desde una IP, esa IP queda bloqueada", $r["ok"] === false && $r["error"] === MSG_BLOQUEADO);
} catch (Throwable $e) {
    $fallos++;
    echo "FALLO  excepción inesperada: " . $e->getMessage() . " en " . basename($e->getFile()) . ":" . $e->getLine() . "\n";
}

echo "\nResumen: $ok OK, $fallos FALLO, $esperados fallo(s) esperado(s).\n";
while (ob_get_level() > 0) {
    ob_end_flush();
}
exit($fallos > 0 ? 1 : 0);
