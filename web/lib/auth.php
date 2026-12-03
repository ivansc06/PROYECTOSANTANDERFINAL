<?php
// Cuentas, sesiones, CSRF, limitador de intentos y mensajes flash.
// Uso en una página: require_once __DIR__ . "/lib/auth.php"; antes de imprimir nada (antes de header.php).

require_once __DIR__ . "/db.php";

const SESION_NOMBRE = "feria_sesion";
const SESION_INACTIVIDAD = 3600;      // 60 min sin actividad con la cuenta abierta = sesión cerrada
const CLAVE_MIN = 10;                 // caracteres
const CLAVE_MAX_BYTES = 72;           // bcrypt ignora lo que pase de 72 bytes
const INTENTOS_MAX_EMAIL = 5;         // fallos por email en la ventana
const INTENTOS_MAX_IP = 20;           // fallos por IP en la ventana
const INTENTOS_VENTANA = 900;         // 15 min
const ROLES = ["visitante", "empresa", "admin"];

const MSG_LOGIN_MAL = "Email o contraseña incorrectos.";
const MSG_BLOQUEADO = "Demasiados intentos. Espera 15 minutos y vuelve a probar.";
const MSG_INACTIVIDAD = "Tu sesión se ha cerrado por inactividad. Vuelve a entrar para seguir.";
const MSG_FORM_CADUCADO = "El formulario llevaba mucho rato abierto. Vuelve a enviarlo, por favor.";

/* ------------------------------------------------------------------ sesión */

/** Arranca la sesión con opciones seguras. Se puede llamar varias veces. */
function iniciar_sesion(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $https = (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off") || (($_SERVER["SERVER_PORT"] ?? "") == 443);
    ini_set("session.use_strict_mode", "1");
    ini_set("session.use_only_cookies", "1");
    ini_set("session.use_trans_sid", "0");
    ini_set("session.cookie_httponly", "1");
    ini_set("session.gc_maxlifetime", (string) SESION_INACTIVIDAD);
    session_name(SESION_NOMBRE);
    session_set_cookie_params([
        "lifetime" => 0,
        "path" => "/",
        "secure" => $https,
        "httponly" => true,
        "samesite" => "Lax",
    ]);
    session_start();

    // Cierre por inactividad: SOLO si hay una cuenta dentro. Antes se aplicaba a cualquier visitante
    // (todas las páginas abren sesión para el CSRF), y quien volvía tras 30 min sin haber entrado
    // nunca veía «Tu sesión se ha cerrado por inactividad». Ver docs/registro-ia.md (03/12).
    $ultimo = $_SESSION["_ultimo"] ?? null;
    // Un visitante sin cuenta no tiene nada que cerrar: conserva su token y su formulario de acceso sigue valiendo.
    if ($ultimo !== null && !empty($_SESSION["usuario_id"]) && time() - (int) $ultimo > SESION_INACTIVIDAD) {
        $_SESSION = [];
        session_regenerate_id(true);
        $_SESSION["_flash"][] = ["info", MSG_INACTIVIDAD];
    }
    $_SESSION["_ultimo"] = time();
}

/** Quita de la cola el aviso de inactividad (tras entrar de nuevo ya no tiene sentido). */
function olvidar_aviso_inactividad(): void
{
    if (!empty($_SESSION["_flash"])) {
        $_SESSION["_flash"] = array_values(array_filter($_SESSION["_flash"], fn($f) => ($f[1] ?? "") !== MSG_INACTIVIDAD));
    }
}

/** IP del cliente (no se fía de cabeceras X-Forwarded-For, que puede inventar cualquiera). */
function ip_cliente(): string
{
    return $_SERVER["REMOTE_ADDR"] ?? "0.0.0.0";
}

/* ----------------------------------------------------------- validaciones */

function normalizar_email(string $email): string
{
    return mb_strtolower(trim($email), "UTF-8");
}

function email_valido(string $email): bool
{
    return strlen($email) <= 254 && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/** Devuelve null si la clave vale o el texto del error. Sin reglas de símbolos raros: solo longitud. */
function validar_clave(string $clave): ?string
{
    if (mb_strlen($clave, "UTF-8") < CLAVE_MIN) {
        return "La contraseña debe tener al menos " . CLAVE_MIN . " caracteres.";
    }
    if (strlen($clave) > CLAVE_MAX_BYTES || str_contains($clave, "\0")) {
        return "La contraseña debe ocupar como máximo 72 bytes y contener texto válido.";
    }
    return null;
}

/** La casilla «Tengo 14 años o más» es obligatoria (RGPD/LOPDGDD: menores de 14 necesitan a sus tutores). */
function validar_mayor14($valorCasilla): bool
{
    return $valorCasilla === true || $valorCasilla === "1" || $valorCasilla === 1 || $valorCasilla === "on";
}

/* ----------------------------------------------------------------- cuentas */

/**
 * Crea una cuenta con cualquier rol (uso interno: seed y panel de admin).
 * Devuelve ["ok" => true, "id" => int] o ["ok" => false, "errores" => [campo => mensaje]].
 */
function crear_cuenta(string $email, string $clave, string $rol = "visitante", ?string $nombre = null, bool $mayor14 = true, ?bool $verificado = null, ?string $consentimiento = null): array
{
    $email = normalizar_email($email);
    $errores = [];
    if (!email_valido($email)) {
        $errores["email"] = "Escribe un email válido.";
    }
    if ($e = validar_clave($clave)) {
        $errores["clave"] = $e;
    }
    if (!in_array($rol, ROLES, true)) {
        $errores["rol"] = "Rol no válido.";
    }
    $nombre = $nombre !== null ? trim($nombre) : null;
    if ($nombre !== null && mb_strlen($nombre) > 150) {
        $errores["nombre"] = "El nombre es demasiado largo.";
    }
    if ($errores) {
        return ["ok" => false, "errores" => $errores];
    }
    try {
        $st = db()->prepare("INSERT INTO usuarios (email, hash_clave, rol, verificado, nombre, mayor14, creado, consentimiento_fecha) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $st->execute([$email, password_hash($clave, PASSWORD_DEFAULT), $rol, $verificado ? 1 : 0, $nombre ?: null, $mayor14 ? 1 : 0, ahora(), $consentimiento]);
    } catch (PDOException $e) {
        if ($e->getCode() === "23000") {
            // no decimos «ya existe» con todas las letras; se invita a iniciar sesión
            return ["ok" => false, "errores" => ["email" => "No se ha podido crear la cuenta con ese email. Si ya tienes cuenta, inicia sesión."]];
        }
        throw $e;
    }
    return ["ok" => true, "id" => (int) db()->lastInsertId()];
}

/** Registro público: siempre rol visitante y con la casilla de 14 años obligatoria. */
function registrar(string $email, string $clave, $casillaMayor14, ?string $nombre = null, bool $consiente = false): array
{
    if (!validar_mayor14($casillaMayor14)) {
        return ["ok" => false, "errores" => ["mayor14" => "Para registrarte tienes que tener 14 años o más."]];
    }
    if (!$consiente) {
        return ["ok" => false, "errores" => ["privacidad" => "Para crear tu cuenta necesitamos tu consentimiento."]];
    }
    // registro_autoverifica = "1": la cuenta nueva puede votar al momento (si la BD no responde, queda sin verificar)
    try {
        $verificada = ajuste_leer("registro_autoverifica", "0") === "1";
    } catch (Throwable $e) {
        $verificada = false;
    }
    return crear_cuenta($email, $clave, "visitante", $nombre, true, $verificada, ahora());
}

/* ------------------------------------------------------- limitador intentos */

function intentos_bloqueado(string $email, string $ip): bool
{
    $desde = time() - INTENTOS_VENTANA;
    $st = db()->prepare("SELECT COUNT(*) FROM intentos_login WHERE email = ? AND momento > ?");
    $st->execute([$email, $desde]);
    if ((int) $st->fetchColumn() >= INTENTOS_MAX_EMAIL) {
        return true;
    }
    $st = db()->prepare("SELECT COUNT(*) FROM intentos_login WHERE ip = ? AND momento > ?");
    $st->execute([$ip, $desde]);
    return (int) $st->fetchColumn() >= INTENTOS_MAX_IP;
}

function intentos_registrar_fallo(string $email, string $ip): void
{
    db()->prepare("INSERT INTO intentos_login (ip, email, momento) VALUES (?, ?, ?)")->execute([$ip, mb_substr($email, 0, 254), time()]);
    // limpieza de lo viejo
    db()->prepare("DELETE FROM intentos_login WHERE momento < ?")->execute([time() - 86400]);
}

function intentos_limpiar(string $email, string $ip): void
{
    db()->prepare("DELETE FROM intentos_login WHERE email = ? AND ip = ?")->execute([$email, $ip]);
}

/* ------------------------------------------------------------ login/logout */

/**
 * Comprueba email y clave. Si van bien, regenera el id de sesión y guarda el usuario.
 * Devuelve ["ok" => true, "usuario" => array] o ["ok" => false, "error" => mensaje genérico].
 */
function login(string $email, string $clave, ?string $ip = null): array
{
    iniciar_sesion();
    $email = normalizar_email($email);
    $ip = $ip ?? ip_cliente();

    if (intentos_bloqueado($email, $ip)) {
        return ["ok" => false, "error" => MSG_BLOQUEADO];
    }

    $st = db()->prepare("SELECT id, hash_clave FROM usuarios WHERE email = ?");
    $st->execute([$email]);
    $fila = $st->fetch();

    // si el email no existe se comprueba contra un hash falso para tardar lo mismo
    $hash = $fila["hash_clave"] ?? '$2y$10$7.GV7m4ys1dxyQX3tZw/zOt5x4czBaGZNuGjtSTPnX8h.O4ePX.6O';
    if (!password_verify($clave, $hash) || !$fila) {
        intentos_registrar_fallo($email, $ip);
        return ["ok" => false, "error" => MSG_LOGIN_MAL];
    }

    if (password_needs_rehash($fila["hash_clave"], PASSWORD_DEFAULT)) {
        db()->prepare("UPDATE usuarios SET hash_clave = ? WHERE id = ?")->execute([password_hash($clave, PASSWORD_DEFAULT), $fila["id"]]);
    }
    intentos_limpiar($email, $ip);

    // id de sesión nuevo ANTES de guardar el login (evita fijación de sesión)
    session_regenerate_id(true);
    $_SESSION["usuario_id"] = (int) $fila["id"];
    $_SESSION["csrf"] = bin2hex(random_bytes(32));
    $_SESSION["_ultimo"] = time();
    olvidar_aviso_inactividad();
    usuario_actual(true);

    return ["ok" => true, "usuario" => usuario_actual()];
}

function logout(): void
{
    iniciar_sesion();
    $_SESSION = [];
    if (ini_get("session.use_cookies") && !headers_sent()) {
        $p = session_get_cookie_params();
        setcookie(session_name(), "", [
            "expires" => time() - 42000, "path" => $p["path"], "domain" => $p["domain"],
            "secure" => $p["secure"], "httponly" => $p["httponly"], "samesite" => $p["samesite"] ?: "Lax",
        ]);
    }
    session_destroy();
    usuario_actual(true);
}

/**
 * Usuario con sesión iniciada (sin hash_clave) o null.
 * Se relee de la base de datos para que un cambio de rol se note enseguida.
 */
function usuario_actual(bool $olvidar = false): ?array
{
    static $cache = false;
    if ($olvidar) {
        $cache = false;
        return null;
    }
    if ($cache !== false) {
        return $cache;
    }
    iniciar_sesion();
    $cache = null;
    if (!empty($_SESSION["usuario_id"]) && bd_disponible()) {
        $st = db()->prepare("SELECT id, email, rol, verificado, nombre, mayor14, creado FROM usuarios WHERE id = ?");
        $st->execute([$_SESSION["usuario_id"]]);
        $cache = $st->fetch() ?: null;
        if ($cache === null) {
            unset($_SESSION["usuario_id"]);
        }
    }
    return $cache;
}

/* ------------------------------------------------------- control de acceso */

/** Acepta solo páginas de esta misma carpeta ("panel.php?x=1"). Cualquier otra cosa → index.php. */
function volver_seguro(?string $volver): string
{
    $volver = (string) $volver;
    if (preg_match('/^[A-Za-z0-9_-]+\.php(\?[A-Za-z0-9_=&%.\-]*)?$/', $volver)) {
        return $volver;
    }
    return "index.php";
}

function redirigir(string $url): void
{
    header("Location: " . $url, true, 303);
    exit;
}

/** Si no hay sesión, manda a login.php?volver=<página actual>. Devuelve el usuario. */
function requiere_login(): array
{
    global $raizWeb;
    $u = usuario_actual();
    if ($u === null) {
        $destino = ($raizWeb ?? "") . "login.php";
        // solo las páginas de la raíz de web/ (volver_seguro no admite carpetas)
        if (($raizWeb ?? "") === "") {
            $actual = volver_seguro(basename($_SERVER["PHP_SELF"] ?? ""));
            if ($actual !== "index.php") {
                $destino .= "?volver=" . rawurlencode($actual);
            }
        }
        redirigir($destino);
    }
    return $u;
}

/**
 * Exige uno de los roles indicados ("empresa" o ["empresa", "admin"]).
 * Sin sesión → login; con otro rol → 403.
 */
function requiere_rol($roles): array
{
    global $raizWeb;
    $u = requiere_login();
    if (!in_array($u["rol"], (array) $roles, true)) {
        http_response_code(403);
        echo '<!DOCTYPE html><html lang="es"><meta charset="UTF-8"><title>Acceso restringido</title><h1>Acceso restringido</h1><p>Tu cuenta no tiene acceso a esta página. <a href="' . ($raizWeb ?? '') . 'mi-cuenta.php">Volver a mi cuenta</a></p></html>';
        exit;
    }
    return $u;
}

/* -------------------------------------------------------------------- CSRF */

function csrf_token(): string
{
    iniciar_sesion();
    if (empty($_SESSION["csrf"])) {
        $_SESSION["csrf"] = bin2hex(random_bytes(32));
    }
    return $_SESSION["csrf"];
}

/** Campo oculto para meter en cada <form method="post">. */
function csrf_campo(): string
{
    return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
}

/** true si el token enviado (por defecto $_POST["csrf"]) coincide con el de la sesión. */
function csrf_validar(?string $token = null): bool
{
    iniciar_sesion();
    $token = $token ?? ($_POST["csrf"] ?? "");
    return !empty($_SESSION["csrf"]) && is_string($token) && hash_equals($_SESSION["csrf"], $token);
}

/**
 * Rechaza un POST sin sesión y token válidos antes de procesar sus campos.
 * En vez de una página en blanco con un 403, vuelve a la misma página con un aviso amable
 * (la redirección es relativa: sirve también en admin/ y empresa/). No se procesa nada del POST.
 */
function exigir_csrf(): void
{
    if (!csrf_validar()) {
        flash("error", MSG_FORM_CADUCADO);
        $pagina = basename($_SERVER["PHP_SELF"] ?? "") ?: "index.php";
        redirigir(preg_match('/^[A-Za-z0-9_-]+\.php$/', $pagina) ? $pagina : "index.php");
    }
}

function campo_post(string $campo): string
{
    return is_string($_POST[$campo] ?? null) ? $_POST[$campo] : "";
}

function pagina_de_rol(string $rol): string
{
    return ["admin" => "admin/index.php", "empresa" => "empresa/panel.php"][$rol] ?? "mi-cuenta.php";
}

/* ------------------------------------------------------------------ flash */

/** Guarda un aviso para la siguiente página. Tipos: ok, error, info. */
function flash(string $tipo, string $mensaje): void
{
    iniciar_sesion();
    $_SESSION["_flash"][] = [$tipo, $mensaje];
}

/** Devuelve y borra los avisos pendientes: [[tipo, mensaje], ...]. */
function flash_sacar(): array
{
    iniciar_sesion();
    $lista = $_SESSION["_flash"] ?? [];
    unset($_SESSION["_flash"]);
    return $lista;
}

/** Imprime los avisos como alertas de Bootstrap (texto ya escapado). */
function flash_mostrar(): void
{
    $clases = ["ok" => "success", "error" => "danger", "info" => "info"];
    foreach (flash_sacar() as [$tipo, $mensaje]) {
        echo '<div class="alert alert-' . ($clases[$tipo] ?? "info") . '" role="alert">' . h($mensaje) . "</div>\n";
    }
}

/* ----------------------------------------------------------------- ajustes */

function ajuste_leer(string $clave, ?string $defecto = null): ?string
{
    $st = db()->prepare("SELECT valor FROM ajustes WHERE clave = ?");
    $st->execute([$clave]);
    $v = $st->fetchColumn();
    return $v === false ? $defecto : $v;
}

/** Solo para el panel de admin (compruébalo con requiere_rol("admin") antes). */
function ajuste_guardar(string $clave, string $valor): void
{
    $pdo = db();
    $pdo->beginTransaction();
    $pdo->prepare("DELETE FROM ajustes WHERE clave = ?")->execute([$clave]);
    $pdo->prepare("INSERT INTO ajustes (clave, valor) VALUES (?, ?)")->execute([$clave, $valor]);
    $pdo->commit();
}
