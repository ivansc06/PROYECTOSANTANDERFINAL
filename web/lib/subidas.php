<?php
// Subida segura de archivos (logo y vídeo), siguiendo la guía de OWASP:
// lista cerrada de extensiones Y de tipos MIME reales (finfo), tamaño máximo, nombre aleatorio,
// carpeta privada y entrega por subida.php. De un SVG solo se conservan formas geométricas.

require_once __DIR__ . "/nucleo.php";

const SUBIDAS_TIPOS = [
    "logo" => [
        "max" => 1048576, // 1 MB
        "mime" => ["image/png" => "png", "image/jpeg" => "jpg", "image/webp" => "webp", "image/svg+xml" => "svg"],
        "ext" => ["png", "jpg", "jpeg", "webp", "svg"],
    ],
    "video" => [
        "max" => 52428800, // 50 MB
        "mime" => ["video/mp4" => "mp4"],
        "ext" => ["mp4"],
    ],
];
const SUBIDAS_PIXELES_MAX = 4000; // ancho y alto máximo de un logo
const SUBIDAS_PATRON_ID = '/^[a-f0-9]{32}\.(png|jpg|webp|svg|mp4)$/D';
const SUBIDAS_CONTENT_TYPE = ["png" => "image/png", "jpg" => "image/jpeg", "webp" => "image/webp", "svg" => "image/svg+xml", "mp4" => "video/mp4"];

function carpeta_subidas(): string
{
    return carpeta_privada("subidas", true);
}

/** Reconstruye un documento nuevo con formas, colores planos y coordenadas. */
function logo_svg_geometrico(string $ruta): ?string
{
    $ns = "http://www.w3.org/2000/svg";
    $origen = new DOMDocument();
    if (!@$origen->loadXML(file_get_contents($ruta), LIBXML_NONET) || $origen->doctype !== null
        || $origen->documentElement->localName !== "svg" || $origen->documentElement->namespaceURI !== $ns
        || $origen->getElementsByTagName("*")->length > 1500) {
        return null;
    }
    $numeros = '/^[-+0-9.eE,\s]+$/D';
    $atributos = array_fill_keys(explode(" ", "viewBox x y x1 y1 x2 y2 width height cx cy r rx ry stroke-width opacity fill-opacity stroke-opacity points"), $numeros);
    $atributos += [
        "d" => '/^[MmZzLlHhVvCcSsQqTtAa0-9eE+.,\s-]+$/D',
        "fill" => '/^(?:#[0-9a-f]{3,8}|[a-z]{1,20})$/iD',
        "stroke" => '/^(?:#[0-9a-f]{3,8}|[a-z]{1,20})$/iD',
        "fill-rule" => '/^(?:nonzero|evenodd)$/D',
        "stroke-linecap" => '/^(?:round|square|butt)$/D',
        "stroke-linejoin" => '/^(?:round|bevel|miter)$/D',
        "transform" => '/^(?:(?:matrix|scale|translate|rotate|skewX|skewY)\s*\([-+0-9.eE,\s]+\)\s*)+$/D',
    ];
    $destino = new DOMDocument("1.0", "UTF-8");
    $formas = ["svg", "g", "path", "rect", "circle", "ellipse", "polygon", "polyline", "line"];
    $copiar = function (DOMElement $forma, DOMNode $padre) use (&$copiar, $destino, $ns, $formas, $atributos): bool {
        if ($forma->namespaceURI !== $ns || !in_array($forma->localName, $formas, true)) {
            return false;
        }
        $nodo = $destino->createElementNS($ns, $forma->localName);
        $padre->appendChild($nodo);
        foreach ($forma->attributes as $atributo) {
            $nombre = $atributo->nodeName;
            if ($atributo->namespaceURI || !isset($atributos[$nombre]) || !preg_match($atributos[$nombre], $atributo->value)) {
                return false;
            }
            $nodo->setAttribute($nombre, $atributo->value);
        }
        foreach ($forma->childNodes as $hijo) {
            if ($hijo instanceof DOMElement && !$copiar($hijo, $nodo)) {
                return false;
            }
        }
        return true;
    };
    return $copiar($origen->documentElement, $destino) ? $destino->saveXML($destino->documentElement) : null;
}

/**
 * Comprueba un archivo ya en disco. Devuelve ["ok" => true, "ext" => ...] o ["ok" => false, "error" => ...].
 * No se fía del Content-Type que manda el navegador: mira el contenido con finfo.
 */
function validar_archivo(string $rutaTmp, string $nombreOriginal, string $tipo): array
{
    if (!isset(SUBIDAS_TIPOS[$tipo])) {
        return ["ok" => false, "error" => "Tipo de subida no permitido."];
    }
    $reglas = SUBIDAS_TIPOS[$tipo];
    if (!is_file($rutaTmp)) {
        return ["ok" => false, "error" => "No ha llegado ningún archivo."];
    }
    $tam = filesize($rutaTmp);
    if ($tam === 0 || $tam > $reglas["max"]) {
        return ["ok" => false, "error" => "El archivo pesa demasiado (máximo " . round($reglas["max"] / 1048576) . " MB)."];
    }
    $ext = strtolower(pathinfo($nombreOriginal, PATHINFO_EXTENSION));
    if (!in_array($ext, $reglas["ext"], true)) {
        return ["ok" => false, "error" => "Formato no permitido. Usa: " . implode(", ", $reglas["ext"]) . "."];
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($rutaTmp);
    if (!isset($reglas["mime"][$mime])) {
        return ["ok" => false, "error" => "El contenido del archivo no coincide con un formato permitido."];
    }
    $extReal = $reglas["mime"][$mime];
    // la extensión del nombre tiene que cuadrar con el contenido (jpeg cuenta como jpg)
    if (($ext === "jpeg" ? "jpg" : $ext) !== $extReal) {
        return ["ok" => false, "error" => "La extensión no coincide con el contenido del archivo."];
    }
    if ($extReal === "svg") {
        $svg = logo_svg_geometrico($rutaTmp);
        return $svg === null
            ? ["ok" => false, "error" => "Este SVG necesita elementos no admitidos. Exporta el logo a PNG o usa formas geométricas con colores planos."]
            : ["ok" => true, "ext" => "svg", "svg" => $svg];
    }
    if ($tipo === "logo") {
        $info = @getimagesize($rutaTmp);
        if ($info === false || $info[0] < 1 || $info[1] < 1 || $info[0] > SUBIDAS_PIXELES_MAX || $info[1] > SUBIDAS_PIXELES_MAX) {
            return ["ok" => false, "error" => "La imagen no es válida o es demasiado grande (máx. 4000×4000 px)."];
        }
    }
    return ["ok" => true, "ext" => $extReal];
}

/**
 * Guarda un archivo que viene de un formulario (un elemento de $_FILES).
 * Devuelve ["ok" => true, "id" => "a1b2...png", "url" => "subida.php?id=..."] o ["ok" => false, "error" => ...].
 * Guarda el "id" en la base de datos (centros.logo, videos.ruta) y enlázalo con la "url".
 */
function subir_archivo(array $archivo, string $tipo): array
{
    $error = $archivo["error"] ?? UPLOAD_ERR_NO_FILE;
    if ($error !== UPLOAD_ERR_OK) {
        $textos = [
            UPLOAD_ERR_INI_SIZE => "El archivo supera el límite del servidor.",
            UPLOAD_ERR_FORM_SIZE => "El archivo supera el límite del formulario.",
            UPLOAD_ERR_NO_FILE => "No has elegido ningún archivo.",
        ];
        return ["ok" => false, "error" => $textos[$error] ?? "La subida ha fallado. Prueba otra vez."];
    }
    if (!is_string($archivo["tmp_name"] ?? null) || !is_string($archivo["name"] ?? null) || !is_uploaded_file($archivo["tmp_name"])) {
        return ["ok" => false, "error" => "Subida no válida."];
    }
    $v = validar_archivo($archivo["tmp_name"], (string) ($archivo["name"] ?? ""), $tipo);
    if (!$v["ok"]) {
        return $v;
    }
    $id = bin2hex(random_bytes(16)) . "." . $v["ext"];
    $ruta = carpeta_subidas() . "/" . $id;
    $guardado = isset($v["svg"])
        ? file_put_contents($ruta, $v["svg"], LOCK_EX) === strlen($v["svg"])
        : move_uploaded_file($archivo["tmp_name"], $ruta);
    if (!$guardado) {
        if (is_file($ruta)) {
            unlink($ruta);
        }
        return ["ok" => false, "error" => "No se ha podido guardar el archivo."];
    }
    return ["ok" => true, "id" => $id, "url" => subida_url($id)];
}

/** URL relativa para mostrar un archivo subido (o "" si el id no es válido). */
function subida_url(?string $id): string
{
    return ($id !== null && preg_match(SUBIDAS_PATRON_ID, $id)) ? "subida.php?id=" . $id : "";
}

/**
 * Emblema ficticio de un centro de EJEMPLO (siglas E01..E20 -> img/emblemas/ejemplo-nn.svg).
 * Solo se usa cuando el centro no tiene logo subido. Devuelve "" si no aplica o no existe el archivo.
 */
function emblema_ejemplo(array $centro): string
{
    if (empty($centro["ejemplo"]) || !preg_match('/^E(0[1-9]|1[0-9]|20)$/D', (string) ($centro["siglas"] ?? ""), $m)) {
        return "";
    }
    $relativa = "img/emblemas/ejemplo-" . $m[1] . ".svg";
    return is_file(__DIR__ . "/../" . $relativa) ? $relativa : "";
}

/**
 * Datos del vídeo de muestra de un centro de EJEMPLO: póster SVG local y, si existe en este servidor,
 * el reel local (los .mp4 no van al git). Devuelve null si el centro no es de ejemplo.
 */
function video_ejemplo(array $centro): ?array
{
    if (empty($centro["ejemplo"]) || !preg_match('/^E(0[1-9]|1[0-9]|20)$/D', (string) ($centro["siglas"] ?? ""), $m)) {
        return null;
    }
    $poster = "img/videos-ejemplo/ejemplo-" . $m[1] . ".svg";
    if (!is_file(__DIR__ . "/../" . $poster)) {
        return null;
    }
    $reels = ["reel-spot", "reel-pitch", "reel-socio", "reel-detras"];
    $reel = "videos/" . $reels[((int) $m[1] - 1) % 4] . ".mp4";
    return ["poster" => $poster, "reel" => is_file(__DIR__ . "/../" . $reel) ? $reel : null];
}

/** Ruta en disco de un id válido que exista, o null. */
function subida_ruta(string $id): ?string
{
    if (!preg_match(SUBIDAS_PATRON_ID, $id)) {
        return null;
    }
    $ruta = carpeta_subidas() . "/" . $id;
    return is_file($ruta) ? $ruta : null;
}

/** Borra un archivo subido (cuando una empresa cambia su logo, por ejemplo). */
function subida_borrar(?string $id): void
{
    if ($id !== null && ($ruta = subida_ruta($id))) {
        @unlink($ruta);
    }
}
