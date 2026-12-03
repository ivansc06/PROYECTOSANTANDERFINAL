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

    /* 1. Votos a empresas (web/empresas.txt): duplicados y categorías distintas */
    $empresas = empresas_votables();
    prueba("Se pueden votar las 20 empresas de empresas.txt", count($empresas) === 20, "hay " . count($empresas));
    prueba("La clave de empresa es estable y sin tildes", empresa_clave("Taller Elèctric BCN") === "taller-electric-bcn" && empresa_clave("Ebro Autómata") === "ebro-automata");
    [$e1, $e2] = array_slice(array_keys($empresas), 0, 2);
    ajuste_guardar("votacion_abierta", "1");
    $v = $cuenta("votante@prueba.test", "visitante", true);
    prueba("Primer voto en 'mejor-stand' es OK", votar($v, $e1, "mejor-stand") === VOTO_OK);
    prueba("Segundo voto en la misma categoría es duplicado", votar($v, $e2, "mejor-stand") === VOTO_DUPLICADO);
    prueba("Misma empresa, misma categoría también es duplicado", votar($v, $e1, "mejor-stand") === VOTO_DUPLICADO);
    prueba("Voto en otra categoría ('innovador') es OK", votar($v, $e2, "innovador") === VOTO_OK);
    $nVotos = (int) $pdo->query("SELECT COUNT(*) FROM votos_empresas WHERE usuario_id = $v")->fetchColumn();
    prueba("Quedan exactamente 2 votos guardados", $nVotos === 2, "hay $nVotos");
    prueba("votos_de_usuario devuelve la empresa votada por categoría", votos_de_usuario($v) == ["mejor-stand" => $e1, "innovador" => $e2]);
    prueba("Categoría inexistente se rechaza", votar($v, $e1, "no-existe") === VOTO_CATEGORIA_INVALIDA);
    prueba("Empresa inexistente se rechaza", votar($v, "no-existe-sa", "publico") === VOTO_EMPRESA_INVALIDA);
    $res = votos_resultados("mejor-stand");
    prueba("El recuento lista las 20 empresas y pone primero la votada", count($res) === 20 && $res[0]["clave"] === $e1 && $res[0]["votos"] === 1);

    /* 2. Votación cerrada */
    $v2 = $cuenta("votante2@prueba.test", "visitante", true);
    ajuste_guardar("votacion_abierta", "0");
    prueba("Con la votación cerrada ('0') no se puede votar", votar($v2, $e1, "publico") === VOTO_CERRADA);
    ajuste_guardar("votacion_abierta", "cerrada");
    prueba("Con la votación 'cerrada' no se puede votar", votar($v2, $e1, "publico") === VOTO_CERRADA);
    ajuste_guardar("votacion_abierta", "1");
    ajuste_guardar("votacion_fin", "2000-01-01 00:00:00");
    prueba("Pasada la fecha de fin no se puede votar", votar($v2, $e1, "publico") === VOTO_CERRADA);
    ajuste_guardar("votacion_fin", "");
    ajuste_guardar("votacion_inicio", "2999-01-01 00:00:00");
    prueba("Antes de la fecha de inicio no se puede votar", votar($v2, $e1, "publico") === VOTO_CERRADA);
    ajuste_guardar("votacion_inicio", "");
    prueba("Reabierta, el voto vuelve a funcionar", votar($v2, $e1, "publico") === VOTO_OK);

    /* 3. Cuenta sin verificar y roles que no votan */
    $nv = $cuenta("sinverificar@prueba.test", "visitante", false);
    $res = votar($nv, $e1, "publico");
    prueba("Cuenta no verificada no puede votar", $res === VOTO_NO_VERIFICADO, "devuelve '$res'");
    $emp = $cuenta("empresa-vota@prueba.test", "empresa", true);
    prueba("Una empresa no puede votar", votar($emp, $e1, "publico") === VOTO_NO_PERMITIDO);
    prueba("Usuario inexistente no puede votar", votar(99999, $e1, "publico") === VOTO_NO_PERMITIDO);

    /* 3b. Votación en bloque (votar_todos), esquema v8 y autoverificación */
    prueba("El esquema instalado es la versión " . ESQUEMA_VERSION, (int) ajuste_leer("esquema_version") === ESQUEMA_VERSION);
    prueba("Una instalación nueva nace con la votación abierta y sin fechas",
        AJUSTES_INICIALES["votacion_abierta"] === "1" && AJUSTES_INICIALES["votacion_inicio"] === "" && AJUSTES_INICIALES["votacion_fin"] === "");
    prueba("Una instalación nueva autoverifica el registro", AJUSTES_INICIALES["registro_autoverifica"] === "1");
    prueba("Las categorías salen en el orden de la página", array_column(categorias_listar(), "clave") === ["publico", "mejor-stand", "innovador"]);

    $reg = registrar("autoverifica@prueba.test", $clave, "on", "Auto", true);
    $verif = $reg["ok"] ? (int) $pdo->query("SELECT verificado FROM usuarios WHERE id = " . (int) $reg["id"])->fetchColumn() : -1;
    prueba("Una cuenta recién registrada queda verificada (registro_autoverifica = 1)", $reg["ok"] && $verif === 1);
    ajuste_guardar("registro_autoverifica", "0");
    $reg0 = registrar("sinauto@prueba.test", $clave, "on", "Sin", true);
    prueba("Con registro_autoverifica = 0 la cuenta queda sin verificar", $reg0["ok"] && (int) $pdo->query("SELECT verificado FROM usuarios WHERE id = " . (int) $reg0["id"])->fetchColumn() === 0);
    ajuste_guardar("registro_autoverifica", "1");
    $pdo->prepare("DELETE FROM usuarios WHERE email IN ('autoverifica@prueba.test','sinauto@prueba.test')")->execute();

    ajuste_guardar("votacion_abierta", "1");
    $b1 = $cuenta("bloque1@prueba.test", "visitante", true);
    $claves = array_keys($empresas);
    $todas = ["publico" => $claves[0], "mejor-stand" => $claves[1], "innovador" => $claves[2]];
    prueba("Faltando una categoría, no se guarda nada (incompleto)", votar_todos($b1, ["publico" => $claves[0], "mejor-stand" => $claves[1]]) === VOTO_INCOMPLETO
        && votos_de_usuario($b1) === []);
    prueba("Empresa inexistente en una categoría: se rechaza y no se guarda nada",
        votar_todos($b1, ["publico" => $claves[0], "mejor-stand" => "no-existe-sa", "innovador" => $claves[2]]) === VOTO_EMPRESA_INVALIDA && votos_de_usuario($b1) === []);
    prueba("Categoría de más (inexistente): se rechaza", votar_todos($b1, $todas + ["otra" => $claves[3]]) === VOTO_CATEGORIA_INVALIDA && votos_de_usuario($b1) === []);
    prueba("Los 3 votos a la vez se guardan (OK)", votar_todos($b1, $todas) === VOTO_OK);
    prueba("Quedan exactamente las 3 elecciones", votos_de_usuario($b1) == $todas);
    prueba("Votar otra vez en bloque es duplicado y no cambia nada",
        votar_todos($b1, ["publico" => $claves[5], "mejor-stand" => $claves[6], "innovador" => $claves[7]]) === VOTO_DUPLICADO && votos_de_usuario($b1) == $todas);

    // todo o nada: con una categoría ya votada, el bloque entero se deshace
    $b2 = $cuenta("bloque2@prueba.test", "visitante", true);
    prueba("Voto suelto previo en 'innovador' (OK)", votar($b2, $claves[4], "innovador") === VOTO_OK);
    prueba("Un bloque que choca en una categoría devuelve duplicado...", votar_todos($b2, $todas) === VOTO_DUPLICADO);
    prueba("...y deshace los demás votos (todo o nada)", votos_de_usuario($b2) == ["innovador" => $claves[4]]);

    // sin verificar y votación cerrada
    $b3 = $cuenta("bloque3@prueba.test", "visitante", false);
    prueba("Cuenta sin verificar no vota en bloque", votar_todos($b3, $todas) === VOTO_NO_VERIFICADO && votos_de_usuario($b3) === []);
    $b4 = $cuenta("bloque4@prueba.test", "visitante", true);
    ajuste_guardar("votacion_abierta", "0");
    prueba("Con la votación cerrada no vota en bloque", votar_todos($b4, $todas) === VOTO_CERRADA && votos_de_usuario($b4) === []);
    ajuste_guardar("votacion_abierta", "1");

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
    prueba("La cuenta registrada es visitante y queda verificada (registro_autoverifica)", $fila && $fila["rol"] === "visitante" && (int) $fila["verificado"] === 1);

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

    /* 6. Sesión: «Tu sesión se ha cerrado por inactividad» solo si había una cuenta abierta (fallo del 03/12) */
    $peticion = function (): void { // simula otra petición del mismo navegador (misma cookie)
        session_write_close();
        usuario_actual(true);
        iniciar_sesion();
    };
    $hayAviso = fn(): bool => in_array(MSG_INACTIVIDAD, array_column($_SESSION["_flash"] ?? [], 1), true);

    logout();
    iniciar_sesion();
    unset($_SESSION["_flash"]);
    $tokenAnonimo = csrf_token();
    $_SESSION["_ultimo"] = time() - SESION_INACTIVIDAD - 600; // visitante sin cuenta que vuelve 70 min después
    $peticion();
    prueba("Sin cuenta, volver tras más de 1 h NO da el aviso de inactividad", !$hayAviso());
    prueba("Sin cuenta, el token del formulario de acceso sigue valiendo", csrf_validar($tokenAnonimo));

    $_SESSION["_flash"][] = ["info", MSG_INACTIVIDAD]; // aviso que el código anterior dejaba en cola
    $r = login("votante@prueba.test", $clave, "10.0.7.1");
    prueba("Login correcto con la sesión anónima antigua", $r["ok"] === true);
    prueba("Tras entrar no queda en cola el aviso de inactividad", !$hayAviso());

    $_SESSION["_ultimo"] = time() - 300; // última actividad hace 5 min
    $tokenCuenta = csrf_token();
    $peticion();
    $u = usuario_actual();
    prueba("Con actividad hace 5 min la sesión sigue abierta", $u !== null && $u["email"] === "votante@prueba.test");
    prueba("...sin aviso de inactividad", !$hayAviso());
    prueba("...y el token CSRF del formulario de voto sigue valiendo", csrf_validar($tokenCuenta));
    prueba("Un usuario con sesión iniciada puede votar", $u !== null && votar((int) $u["id"], $e1, "publico") === VOTO_OK);

    $_SESSION["_ultimo"] = time() - SESION_INACTIVIDAD - 60; // de verdad más de 1 h sin hacer nada
    $peticion();
    prueba("Con la cuenta abierta y más de 1 h sin actividad, la sesión se cierra", usuario_actual() === null);
    prueba("...y entonces sí se avisa", $hayAviso());
} catch (Throwable $e) {
    $fallos++;
    echo "FALLO  excepción inesperada: " . $e->getMessage() . " en " . basename($e->getFile()) . ":" . $e->getLine() . "\n";
}

echo "\nResumen: $ok OK, $fallos FALLO, $esperados fallo(s) esperado(s).\n";
while (ob_get_level() > 0) {
    ob_end_flush();
}
exit($fallos > 0 ? 1 : 0);
