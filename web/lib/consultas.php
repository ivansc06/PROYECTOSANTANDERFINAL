<?php
// Lecturas y escrituras que usan las páginas: centros, programa, vídeos y votación.
// Todas con consultas preparadas. Ninguna devuelve emails de visitantes.

require_once __DIR__ . "/db.php";
require_once __DIR__ . "/centros_red.php";

const VOTO_OK = "ok";
const VOTO_DUPLICADO = "duplicado";             // ya votó en esa categoría
const VOTO_CERRADA = "cerrada";                 // votación cerrada o fuera de fechas
const VOTO_NO_VERIFICADO = "no_verificado";     // cuenta sin verificar
const VOTO_NO_PERMITIDO = "no_permitido";       // no es visitante (empresas y admin no votan) o no existe
const VOTO_EMPRESA_INVALIDA = "empresa_invalida";
const VOTO_CATEGORIA_INVALIDA = "categoria_invalida";
const VOTO_INCOMPLETO = "incompleto";                 // falta elegir alguna de las categorías

const VOTO_MENSAJES = [
    VOTO_OK => "¡Voto registrado! Gracias por participar.",
    VOTO_DUPLICADO => "Ya has votado: solo se puede votar una vez por premio.",
    VOTO_CERRADA => "La votación no está abierta ahora mismo.",
    VOTO_NO_VERIFICADO => "Tu cuenta todavía no está verificada.",
    VOTO_NO_PERMITIDO => "Solo los visitantes registrados pueden votar.",
    VOTO_EMPRESA_INVALIDA => "Elige una de las empresas de la lista.",
    VOTO_CATEGORIA_INVALIDA => "Esa categoría de voto no existe.",
    VOTO_INCOMPLETO => "Elige una empresa en cada una de las tres categorías antes de enviar.",
];

const SUBIDAS_PATRON_ID_VIDEO = '/^[a-f0-9]{32}\.mp4$/';
const STAND_MODELOS = ["clasico" => "Clásico", "arco" => "Arco", "mirador" => "Mirador"];

/**
 * Modelo de stand que se dibuja: el guardado si es válido; si está vacío, «clasico».
 * Los centros de la red sin modelo reparten los tres (E01 clásico, E02 arco, E03 mirador…)
 * para que el pabellón enseñe las variantes. No se guarda nada en la base de datos.
 */
function centro_stand_modelo(array $centro): string
{
    $guardado = (string) ($centro["stand_modelo"] ?? "");
    if (isset(STAND_MODELOS[$guardado])) {
        return $guardado;
    }
    $numero = centro_numero_plaza($centro);
    if ($numero !== null) {
        $claves = array_keys(STAND_MODELOS);
        return $claves[((int) $numero - 1) % count($claves)];
    }
    return "clasico";
}

// Campos que una empresa puede cambiar de su centro
const CENTRO_CAMPOS_EDITABLES = [
    "nombre", "ciudad", "descripcion", "siglas", "logo", "stand_color", "stand_modelo",
    "enlace_meet", "telefono", "direccion", "email_contacto", "web", "imagen",
];

/* ----------------------------------------------------------------- centros */

/** Escapa % y _ para usar texto del usuario dentro de LIKE (escape "!", igual en SQLite y MySQL). */
function like_escapar(string $texto): string
{
    return "%" . strtr($texto, ["!" => "!!", "%" => "!%", "_" => "!_"]) . "%";
}

/**
 * Los 20 centros de la red como filas con la forma de la tabla `centros`. Sirven de plan B cuando no hay base
 * de datos. El id es el número de plaza (1..20): coincide con el que les da la instalación nueva.
 */
function centros_sin_bd(): array
{
    $filas = [];
    foreach (CENTROS_RED as $numero => $c) {
        $filas[] = [
            "id" => (int) $numero, "usuario_id" => null, "nombre" => $c["nombre"], "ciudad" => $c["ciudad"],
            "descripcion" => $c["descripcion"], "siglas" => $c["siglas"], "logo" => null, "stand_color" => $c["color"],
            "stand_modelo" => null, "enlace_meet" => null, "telefono" => null, "direccion" => null,
            "email_contacto" => null, "web" => $c["web"], "imagen" => $c["imagen"], "ejemplo" => 0, "creado" => null,
        ];
    }
    return $filas;
}

/**
 * Lista de centros. $q busca en nombre, siglas y descripción; $ciudad filtra exacto.
 * Primero los reales, luego los de ejemplo; por nombre.
 */
function centros_listar(string $q = "", string $ciudad = ""): array
{
    if (!bd_disponible()) {
        $q = trim($q);
        $filas = array_filter(centros_sin_bd(), static function (array $c) use ($q, $ciudad): bool {
            $texto = $c["nombre"] . " " . $c["siglas"] . " " . $c["descripcion"];
            return ($q === "" || mb_stripos($texto, $q, 0, "UTF-8") !== false)
                && (trim($ciudad) === "" || $c["ciudad"] === trim($ciudad));
        });
        usort($filas, static fn($a, $b) => strcmp($a["nombre"], $b["nombre"]));
        return $filas;
    }
    $sql = "SELECT id, nombre, ciudad, descripcion, siglas, logo, stand_color, stand_modelo, enlace_meet,
                   telefono, direccion, email_contacto, web, imagen, ejemplo
            FROM centros WHERE 1 = 1";
    $param = [];
    $q = trim($q);
    if ($q !== "") {
        $sql .= " AND (nombre LIKE ? ESCAPE '!' OR siglas LIKE ? ESCAPE '!' OR descripcion LIKE ? ESCAPE '!')";
        $l = like_escapar($q);
        array_push($param, $l, $l, $l);
    }
    if (trim($ciudad) !== "") {
        $sql .= " AND ciudad = ?";
        $param[] = trim($ciudad);
    }
    $sql .= " ORDER BY ejemplo ASC, nombre ASC";
    $st = db()->prepare($sql);
    $st->execute($param);
    return $st->fetchAll();
}

function centro_por_id(int $id): ?array
{
    if (!bd_disponible()) {
        foreach (centros_sin_bd() as $c) {
            if ($c["id"] === $id) {
                return $c;
            }
        }
        return null;
    }
    $st = db()->prepare("SELECT * FROM centros WHERE id = ?");
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

/** El centro que gestiona una cuenta de empresa (o null si no tiene). */
function centro_de_usuario(int $usuario_id): ?array
{
    if (!bd_disponible()) {
        return null;
    }
    $st = db()->prepare("SELECT * FROM centros WHERE usuario_id = ?");
    $st->execute([$usuario_id]);
    return $st->fetch() ?: null;
}

/** Ciudades distintas para el filtro (sin vacías). */
function centros_ciudades(): array
{
    if (!bd_disponible()) {
        $ciudades = array_unique(array_column(centros_sin_bd(), "ciudad"));
        sort($ciudades);
        return $ciudades;
    }
    return db()->query("SELECT DISTINCT ciudad FROM centros WHERE ciudad IS NOT NULL AND ciudad <> '' ORDER BY ciudad")->fetchAll(PDO::FETCH_COLUMN);
}

/** Valida los datos de un centro. Devuelve [datos_limpios, errores]. */
function centro_validar(array $datos): array
{
    $limpio = [];
    $errores = [];
    $largos = ["nombre" => 150, "ciudad" => 100, "descripcion" => 2000, "siglas" => 20, "direccion" => 255];

    foreach (CENTRO_CAMPOS_EDITABLES as $campo) {
        if (!array_key_exists($campo, $datos)) {
            continue;
        }
        if (!is_scalar($datos[$campo]) && $datos[$campo] !== null) {
            $errores[$campo] = "El campo tiene un formato incorrecto.";
            continue;
        }
        $v = trim((string) $datos[$campo]);
        $limpio[$campo] = $v === "" ? null : $v;
    }
    foreach ($largos as $campo => $max) {
        if (isset($limpio[$campo]) && mb_strlen($limpio[$campo], "UTF-8") > $max) {
            $errores[$campo] = "Máximo $max caracteres.";
        }
    }
    if (array_key_exists("nombre", $limpio) && $limpio["nombre"] === null) {
        $errores["nombre"] = "El nombre es obligatorio.";
    }
    if (!empty($limpio["enlace_meet"]) && !preg_match('~^https://meet\.google\.com/[a-z]{3}-[a-z]{4}-[a-z]{3}$~', $limpio["enlace_meet"])) {
        $errores["enlace_meet"] = "Usa un enlace de Google Meet como https://meet.google.com/abc-defg-hij";
    }
    if (!empty($limpio["telefono"])) {
        $tel = preg_replace('/[\s.-]/', "", $limpio["telefono"]);
        if (!preg_match('/^\+?[0-9]{9,15}$/', $tel)) {
            $errores["telefono"] = "Teléfono no válido (9 a 15 cifras, puede empezar por +).";
        } else {
            $limpio["telefono"] = $tel;
        }
    }
    if (!empty($limpio["email_contacto"])) {
        $limpio["email_contacto"] = mb_strtolower($limpio["email_contacto"], "UTF-8");
        if (strlen($limpio["email_contacto"]) > 254 || !filter_var($limpio["email_contacto"], FILTER_VALIDATE_EMAIL)) {
            $errores["email_contacto"] = "Email de contacto no válido.";
        }
    }
    if (!empty($limpio["web"]) && !url_http_valida($limpio["web"])) {
        $errores["web"] = "La web debe empezar por http:// o https://";
    }
    if (!empty($limpio["stand_color"]) && !preg_match('/^#[0-9a-fA-F]{6}$/', $limpio["stand_color"])) {
        $errores["stand_color"] = "Color en formato #RRGGBB.";
    }
    if (!empty($limpio["stand_modelo"]) && !isset(STAND_MODELOS[$limpio["stand_modelo"]])) {
        $errores["stand_modelo"] = "Modelo de stand no válido.";
    }
    foreach (["logo", "imagen"] as $campo) {
        if (!empty($limpio[$campo]) && !preg_match('/^[A-Za-z0-9_-][A-Za-z0-9._-]{0,99}$/', $limpio[$campo])) {
            $errores[$campo] = "Nombre de archivo no válido.";
        }
    }
    return [$limpio, $errores];
}

function url_http_valida(string $url): bool
{
    if (strlen($url) > 255 || filter_var($url, FILTER_VALIDATE_URL) === false) {
        return false;
    }
    $esquema = strtolower((string) parse_url($url, PHP_URL_SCHEME));
    return in_array($esquema, ["http", "https"], true);
}

/**
 * Una empresa actualiza SU centro. Solo cambia si centros.usuario_id = $usuario_id.
 * Devuelve ["ok" => true] o ["ok" => false, "errores" => [campo => mensaje]] ("_" = error general).
 */
function centro_actualizar(int $centro_id, int $usuario_id, array $datos): array
{
    $st = db()->prepare("SELECT id, logo FROM centros WHERE id = ? AND usuario_id = ?");
    $st->execute([$centro_id, $usuario_id]);
    $actual = $st->fetch();
    if (!$actual) {
        return ["ok" => false, "errores" => ["_" => "No puedes editar este centro."]];
    }
    [$limpio, $errores] = centro_validar($datos);
    if ($errores) {
        return ["ok" => false, "errores" => $errores];
    }
    if (!$limpio) {
        return ["ok" => true];
    }
    $sets = implode(", ", array_map(fn($c) => "$c = ?", array_keys($limpio))); // nombres de la lista blanca
    $param = array_values($limpio);
    array_push($param, $centro_id, $usuario_id);
    try {
        $sql = "UPDATE centros SET $sets WHERE id = ? AND usuario_id = ?";
        if (array_key_exists("logo", $limpio)) {
            $sql .= " AND COALESCE(logo, '') = ?";
            $param[] = $actual["logo"] ?? "";
        }
        $update = db()->prepare($sql);
        $update->execute($param);
        if (!$update->rowCount()) {
            $st->execute([$centro_id, $usuario_id]);
            $vigente = $st->fetch();
            if (!$vigente || (array_key_exists("logo", $limpio) && $vigente["logo"] !== $limpio["logo"])) {
                return ["ok" => false, "errores" => ["_" => "El stand ha cambiado. Recarga la página antes de guardar."]];
            }
        }
    } catch (PDOException $e) {
        if ($e->getCode() === "23000") {
            return ["ok" => false, "errores" => ["nombre" => "Ya hay otro centro con ese nombre."]];
        }
        throw $e;
    }
    return ["ok" => true, "logo_anterior" => $actual["logo"]];
}

/* ------------------------------------------------------------------ vídeos */

function videos_de_centro(int $centro_id, bool $soloAprobados = true): array
{
    if (!bd_disponible()) {
        return [];
    }
    $sql = "SELECT id, centro_id, titulo, ruta, enlace_externo, aprobado, creado FROM videos WHERE centro_id = ?"
        . ($soloAprobados ? " AND aprobado = 1" : "") . " ORDER BY id";
    $st = db()->prepare($sql);
    $st->execute([$centro_id]);
    return $st->fetchAll();
}

/** Acepta enlaces directos a vídeos. Reconstruye la URL sin parámetros de seguimiento. */
function enlace_video_publico(string $url): ?string
{
    if (!url_http_valida($url)) {
        return null;
    }
    $partes = parse_url($url);
    if ($partes['scheme'] !== 'https' || isset($partes['user']) || isset($partes['port'])) {
        return null;
    }
    $host = strtolower($partes['host']);
    $ruta = $partes['path'] ?? '';
    if (in_array($host, ['vimeo.com', 'www.vimeo.com', 'player.vimeo.com'], true)
        && preg_match('~^/(?:video/)?([0-9]{1,12})(/[a-f0-9]{10})?/?$~D', $ruta, $m)) {
        return 'https://vimeo.com/' . $m[1] . ($m[2] ?? '');
    }
    $id = '';
    if ($host === 'youtu.be') {
        $id = ltrim($ruta, '/');
    } elseif (in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com'], true)) {
        if ($ruta === '/watch') {
            parse_str($partes['query'] ?? '', $parametros);
            $id = $parametros['v'] ?? '';
        } elseif (preg_match('~^/(?:shorts|embed)/([^/]+)$~D', $ruta, $m)) {
            $id = $m[1];
        }
    }
    return is_string($id) && preg_match('/^[A-Za-z0-9_-]{11}$/D', $id)
        ? 'https://www.youtube.com/watch?v=' . $id : null;
}

/**
 * Una empresa añade un vídeo a SU centro: $ruta = id de subir_archivo() o $enlace = URL http(s).
 * Queda sin aprobar hasta que lo apruebe un admin.
 */
function video_agregar(int $centro_id, int $usuario_id, string $titulo, ?string $ruta = null, ?string $enlace = null): array
{
    $st = db()->prepare("SELECT id FROM centros WHERE id = ? AND usuario_id = ?");
    $st->execute([$centro_id, $usuario_id]);
    if ($st->fetchColumn() === false) {
        return ["ok" => false, "errores" => ["_" => "No puedes añadir vídeos a este centro."]];
    }
    $titulo = trim($titulo);
    $errores = [];
    if ($titulo === "" || mb_strlen($titulo, "UTF-8") > 150) {
        $errores["titulo"] = "Escribe un título (máximo 150 caracteres).";
    }
    if (($ruta === null) === ($enlace === null)) {
        $errores["_"] = "Sube un archivo o pon un enlace (uno de los dos).";
    } elseif ($ruta !== null && !preg_match(SUBIDAS_PATRON_ID_VIDEO, $ruta)) {
        $errores["ruta"] = "Archivo de vídeo no válido.";
    } elseif ($enlace !== null && ($enlace = enlace_video_publico($enlace)) === null) {
        $errores["enlace_externo"] = "Usa el enlace HTTPS de un vídeo de YouTube o Vimeo.";
    }
    if ($errores) {
        return ["ok" => false, "errores" => $errores];
    }
    $st = db()->prepare("INSERT INTO videos (centro_id, titulo, ruta, enlace_externo, aprobado, creado)
        SELECT id, ?, ?, ?, 0, ? FROM centros WHERE id = ? AND usuario_id = ?");
    $st->execute([$titulo, $ruta, $enlace, ahora(), $centro_id, $usuario_id]);
    if ($st->rowCount() !== 1) {
        return ["ok" => false, "errores" => ["_" => "Ya no tienes este centro asignado."]];
    }
    return ["ok" => true, "id" => (int) db()->lastInsertId()];
}

/* ---------------------------------------------------------------- programa */

function programa_listar(): array
{
    if (!bd_disponible()) {
        return [];   // agenda_bloques() usa entonces el programa de config.php
    }
    return db()->query(
        "SELECT p.id, p.dia, p.hora, p.hora_fin, p.bloque, p.titulo, p.descripcion, p.centro_id,
                c.nombre AS centro_nombre, p.enlace_meet, p.enlace_externo, p.estado_confirmacion
         FROM programa p LEFT JOIN centros c ON c.id = p.centro_id
         ORDER BY p.dia, p.hora, p.id"
    )->fetchAll();
}

/* --------------------------------------------------------------- votación */

function categorias_listar(): array
{
    if (!bd_disponible()) {
        $filas = [];
        foreach (CATEGORIAS_VOTO as $clave => [$nombre, $descripcion]) {
            $filas[] = ["clave" => $clave, "nombre" => $nombre, "descripcion" => $descripcion];
        }
        return $filas;   // CATEGORIAS_VOTO ya está en el orden de la página
    }
    $filas = db()->query("SELECT clave, nombre, descripcion FROM categorias_voto")->fetchAll();
    $orden = array_flip(array_keys(CATEGORIAS_VOTO));
    usort($filas, static fn($a, $b) => ($orden[$a["clave"]] ?? 99) <=> ($orden[$b["clave"]] ?? 99));
    return $filas;
}

/**
 * true si el ajuste votacion_abierta vale "1" y ahora está entre votacion_inicio y votacion_fin
 * (hora de Madrid; si una fecha está vacía no limita).
 */
function estado_votacion(): string
{
    if (!bd_disponible()) {
        return 'pendiente';   // sin base de datos no se puede votar
    }
    $st = db()->query("SELECT clave, valor FROM ajustes WHERE clave IN ('votacion_abierta', 'votacion_inicio', 'votacion_fin')");
    $a = $st->fetchAll(PDO::FETCH_KEY_PAIR);
    $modo = $a['votacion_abierta'] ?? '0';
    if ($modo !== '1') {
        return $modo === 'cerrada' ? 'finalizada' : 'pendiente';
    }
    $ya = ahora();
    if (!empty($a['votacion_inicio']) && $ya < $a['votacion_inicio']) {
        return 'pendiente';
    }
    return !empty($a['votacion_fin']) && $ya >= $a['votacion_fin'] ? 'finalizada' : 'abierta';
}

function votacion_abierta(): bool
{
    return estado_votacion() === 'abierta';
}

/* Los votos son para las 20 empresas simuladas de web/empresas.txt (desde el 03/12/2026).
 * Cada empresa se identifica por una clave estable sacada de su nombre ("Ebro Autómata" → "ebro-automata"),
 * no por su número de línea, para que reordenar el archivo no cambie a quién va cada voto. */

/** Clave estable de una empresa a partir de su nombre. */
function empresa_clave(string $nombre): string
{
    $nombre = trim($nombre);
    if (function_exists("mb_strtolower")) {
        $t = mb_strtolower($nombre, "UTF-8");
    } else {
        $t = strtr(strtolower($nombre), [
            "Á" => "a", "À" => "a", "Â" => "a", "Ä" => "a", "É" => "e", "È" => "e", "Ê" => "e", "Ë" => "e",
            "Í" => "i", "Ì" => "i", "Î" => "i", "Ï" => "i", "Ó" => "o", "Ò" => "o", "Ô" => "o", "Ö" => "o",
            "Ú" => "u", "Ù" => "u", "Û" => "u", "Ü" => "u", "Ñ" => "n", "Ç" => "c",
        ]);
    }
    $t = strtr($t, ["á" => "a", "à" => "a", "ä" => "a", "â" => "a", "é" => "e", "è" => "e", "ë" => "e", "ê" => "e",
        "í" => "i", "ì" => "i", "ï" => "i", "î" => "i", "ó" => "o", "ò" => "o", "ö" => "o", "ô" => "o",
        "ú" => "u", "ù" => "u", "ü" => "u", "û" => "u", "ñ" => "n", "ç" => "c", "l·l" => "ll"]);
    $t = preg_replace('/[^a-z0-9]+/', '-', $t);
    return substr(trim($t, '-'), 0, 80);
}

/**
 * Empresas que se pueden votar: [clave => ["id", "clave", "nombre", "sector", "centro"]], en el orden del archivo.
 * Mismas reglas que leerEmpresas() de funciones.php (6 a 8 campos, nombre no vacío), así "id" coincide con empresa.php?id=.
 * Los textos van sin escapar: se escapan al imprimir con h().
 */
function empresas_votables(?string $archivo = null): array
{
    static $cache = [];
    $archivo = $archivo ?? dirname(__DIR__) . "/empresas.txt";
    if (isset($cache[$archivo])) {
        return $cache[$archivo];
    }
    $lista = [];
    $n = 0;
    $lineas = @file($archivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lineas !== false) {
        foreach ($lineas as $linea) {
            $linea = trim($linea);
            if ($linea === "" || $linea[0] === "#") {
                continue;
            }
            $campos = array_map("trim", explode("|", $linea));
            if (count($campos) < 6 || count($campos) > 8 || $campos[0] === "") {
                continue;
            }
            $n++;
            $clave = empresa_clave($campos[0]);
            if ($clave === "" || isset($lista[$clave])) {
                continue;
            }
            $lista[$clave] = ["id" => $n, "clave" => $clave, "nombre" => $campos[0], "sector" => $campos[1], "centro" => $campos[3]];
        }
    }
    return $cache[$archivo] = $lista;
}

/**
 * Anota el voto de un visitante a una empresa en una categoría.
 * Permisos (visitante verificado), categoría y plazo se comprueban en la misma sentencia que inserta;
 * la empresa se comprueba antes contra empresas.txt. Un voto por categoría (UNIQUE en la tabla).
 */
function votar(int $usuario_id, string $empresa, string $categoria): string
{
    $pdo = db();
    $ya = ahora();
    if (!isset(empresas_votables()[$empresa])) {
        // primero el plazo y la cuenta, para que el mensaje sea el útil
        if (!votacion_abierta()) {
            return VOTO_CERRADA;
        }
        return VOTO_EMPRESA_INVALIDA;
    }
    $insertar = $pdo->prepare(
        "INSERT INTO votos_empresas (usuario_id, empresa, categoria, creado)
         SELECT u.id, ?, cat.clave, ?
         FROM usuarios u CROSS JOIN categorias_voto cat
         WHERE u.id = ? AND u.rol = 'visitante' AND u.verificado = 1 AND cat.clave = ?
           AND EXISTS (SELECT 1 FROM ajustes WHERE clave = 'votacion_abierta' AND valor = '1')
           AND NOT EXISTS (SELECT 1 FROM ajustes WHERE clave = 'votacion_inicio' AND valor > ?)
           AND NOT EXISTS (SELECT 1 FROM ajustes WHERE clave = 'votacion_fin' AND valor <> '' AND valor <= ?)"
    );
    try {
        $insertar->execute([$empresa, $ya, $usuario_id, $categoria, $ya, $ya]);
    } catch (PDOException $e) {
        if (in_array((int) ($e->errorInfo[1] ?? 0), [19, 1062, 2067], true) && isset(votos_de_usuario($usuario_id)[$categoria])) {
            return VOTO_DUPLICADO;
        }
        throw $e;
    }
    if ($insertar->rowCount() === 1) {
        return VOTO_OK;
    }
    if (!votacion_abierta()) {
        return VOTO_CERRADA;
    }
    $usuario = $pdo->prepare("SELECT rol, verificado FROM usuarios WHERE id = ?");
    $usuario->execute([$usuario_id]);
    $fila = $usuario->fetch();
    if (!$fila || $fila['rol'] !== 'visitante') {
        return VOTO_NO_PERMITIDO;
    }
    if (!$fila['verificado']) {
        return VOTO_NO_VERIFICADO;
    }
    return VOTO_CATEGORIA_INVALIDA;
}

/**
 * Comprueba, sin guardar nada, que hay una empresa válida en CADA categoría y ninguna categoría de más.
 * Devuelve VOTO_OK o VOTO_INCOMPLETO / VOTO_EMPRESA_INVALIDA / VOTO_CATEGORIA_INVALIDA.
 */
function votos_validar(array $elecciones): string
{
    $categorias = array_column(categorias_listar(), "clave");
    $empresas = empresas_votables();
    foreach ($elecciones as $categoria => $empresa) {
        if (!in_array((string) $categoria, $categorias, true)) {
            return VOTO_CATEGORIA_INVALIDA;
        }
    }
    foreach ($categorias as $categoria) {
        $empresa = $elecciones[$categoria] ?? "";
        if (!is_string($empresa) || $empresa === "") {
            return VOTO_INCOMPLETO;
        }
        if (!isset($empresas[$empresa])) {
            return VOTO_EMPRESA_INVALIDA;
        }
    }
    return VOTO_OK;
}

/**
 * Guarda de una vez los votos de un visitante en TODAS las categorías: [categoria => clave de empresa].
 * Es todo o nada (transacción): si una categoría falla, no se guarda ninguna. Un voto por categoría y usuario
 * (UNIQUE en la tabla): si ya había votado, devuelve VOTO_DUPLICADO y no toca nada.
 * Devuelve VOTO_OK u otro código de VOTO_MENSAJES.
 */
function votar_todos(int $usuario_id, array $elecciones): string
{
    $valido = votos_validar($elecciones);
    if ($valido !== VOTO_OK) {
        return $valido;
    }
    $pdo = db();
    $pdo->beginTransaction();
    try {
        foreach (array_column(categorias_listar(), "clave") as $categoria) {
            $resultado = votar($usuario_id, $elecciones[$categoria], $categoria);
            if ($resultado !== VOTO_OK) {
                $pdo->rollBack();
                return $resultado;
            }
        }
        $pdo->commit();
        return VOTO_OK;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/** Votos que ha dado un usuario: [categoria => clave de empresa]. Para marcar «ya votado». */
function votos_de_usuario(int $usuario_id): array
{
    $st = db()->prepare("SELECT categoria, empresa FROM votos_empresas WHERE usuario_id = ?");
    $st->execute([$usuario_id]);
    return $st->fetchAll(PDO::FETCH_KEY_PAIR);
}

/** Recuento de una categoría: [{clave, id, nombre, centro, votos}] de todas las empresas, de más a menos votos. Sin datos de votantes. */
function votos_resultados(string $categoria): array
{
    $st = db()->prepare("SELECT empresa, COUNT(*) AS votos FROM votos_empresas WHERE categoria = ? GROUP BY empresa");
    $st->execute([$categoria]);
    $cuenta = $st->fetchAll(PDO::FETCH_KEY_PAIR);
    $filas = [];
    foreach (empresas_votables() as $clave => $e) {
        $filas[] = ["clave" => $clave, "id" => $e["id"], "nombre" => $e["nombre"], "centro" => $e["centro"], "votos" => (int) ($cuenta[$clave] ?? 0)];
    }
    usort($filas, fn($a, $b) => [$b["votos"], $a["nombre"]] <=> [$a["votos"], $b["nombre"]]);
    return $filas;
}
