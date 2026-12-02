<?php
// Genera los 20 emblemas y los 20 pósters de vídeo de los centros de EJEMPLO.
// Uso: C:\xampp\php\php.exe herramientas\generar_emblemas.php
// Salida: web/img/emblemas/ejemplo-01.svg ... ejemplo-20.svg y web/img/videos-ejemplo/ejemplo-01.svg ... ejemplo-20.svg
// Solo formas geométricas y colores planos (sin texto, scripts ni imágenes externas), para que pasen logo_svg_geometrico().
// Todo es ficticio: no copia ningún logo real ni la estrella de La Salle.

$raiz = dirname(__DIR__);
$carpetaEmblemas = "$raiz/web/img/emblemas";
$carpetaPosters = "$raiz/web/img/videos-ejemplo";
foreach ([$carpetaEmblemas, $carpetaPosters] as $carpeta) {
    if (!is_dir($carpeta) && !mkdir($carpeta, 0755, true)) {
        fwrite(STDERR, "No se puede crear $carpeta\n");
        exit(1);
    }
}

// Mismos colores que la siembra de centros de ejemplo (esquema.php / base_datos.sql)
const COLORES_STAND = ["#1f5faf", "#08756d", "#6c508c", "#aa4f35"];
const AZUL_OSCURO = "#002a55";
const AMARILLO = "#ffd100";
const GRIS = "#6b7280";
const BLANCO = "#ffffff";

// Siluetas exteriores sobre un lienzo de 100x100 (%s = color de relleno)
function silueta(int $tipo, string $relleno): string
{
    $borde = 'stroke="' . AZUL_OSCURO . '" stroke-width="3" stroke-linejoin="round"';
    $formas = [
        0 => '<path d="M50 6 L88 18 V50 C88 74 70 88 50 95 C30 88 12 74 12 50 V18 Z" %s/>',
        1 => '<circle cx="50" cy="50" r="44" %s/>',
        2 => '<polygon points="50,6 90,28 90,72 50,94 10,72 10,28" %s/>',
        3 => '<polygon points="50,5 95,50 50,95 5,50" %s/>',
        4 => '<rect x="8" y="8" width="84" height="84" rx="18" ry="18" %s/>',
        5 => '<polygon points="30,6 70,6 94,30 94,70 70,94 30,94 6,70 6,30" %s/>',
        6 => '<polygon points="50,6 94,38 77,92 23,92 6,38" %s/>',
        7 => '<polygon points="12,8 88,8 88,62 50,94 12,62" %s/>',
        8 => '<ellipse cx="50" cy="50" rx="45" ry="37" %s/>',
        9 => '<polygon points="50,8 94,86 6,86" %s/>',
    ];
    return sprintf($formas[$tipo], 'fill="' . $relleno . '" ' . $borde);
}

// Símbolos interiores (centrados cerca de 50,52). Sin texto: solo formas.
function simbolo(int $tipo): string
{
    $b = BLANCO;
    $a = AMARILLO;
    $o = AZUL_OSCURO;
    $simbolos = [
        0 => "<circle cx=\"50\" cy=\"54\" r=\"17\" fill=\"$a\"/><circle cx=\"50\" cy=\"54\" r=\"17\" fill=\"none\" stroke=\"$b\" stroke-width=\"4\"/>",
        1 => "<polyline points=\"32,44 50,60 68,44\" fill=\"none\" stroke=\"$b\" stroke-width=\"7\" stroke-linecap=\"round\" stroke-linejoin=\"round\"/><polyline points=\"32,60 50,76 68,60\" fill=\"none\" stroke=\"$a\" stroke-width=\"7\" stroke-linecap=\"round\" stroke-linejoin=\"round\"/>",
        2 => "<rect x=\"32\" y=\"38\" width=\"9\" height=\"34\" fill=\"$b\"/><rect x=\"46\" y=\"30\" width=\"9\" height=\"42\" fill=\"$a\"/><rect x=\"60\" y=\"44\" width=\"9\" height=\"28\" fill=\"$b\"/>",
        3 => "<polygon points=\"50,34 68,54 50,74 32,54\" fill=\"$a\"/><circle cx=\"50\" cy=\"54\" r=\"6\" fill=\"$o\"/>",
        4 => "<rect x=\"44\" y=\"34\" width=\"12\" height=\"40\" fill=\"$b\"/><rect x=\"30\" y=\"48\" width=\"40\" height=\"12\" fill=\"$a\"/>",
        5 => "<rect x=\"30\" y=\"38\" width=\"40\" height=\"7\" fill=\"$b\"/><rect x=\"30\" y=\"51\" width=\"40\" height=\"7\" fill=\"$a\"/><rect x=\"30\" y=\"64\" width=\"40\" height=\"7\" fill=\"$b\"/>",
        6 => "<circle cx=\"50\" cy=\"54\" r=\"20\" fill=\"none\" stroke=\"$b\" stroke-width=\"5\"/><circle cx=\"50\" cy=\"54\" r=\"9\" fill=\"$a\"/>",
        7 => "<polygon points=\"28,72 46,36 56,56 62,46 74,72\" fill=\"$a\"/><line x1=\"26\" y1=\"74\" x2=\"76\" y2=\"74\" stroke=\"$b\" stroke-width=\"4\" stroke-linecap=\"round\"/>",
    ];
    return $simbolos[$tipo];
}

function emblema(int $indice): string
{
    $color = COLORES_STAND[$indice % 4];
    $forma = $indice % 10;
    $simbolo = ($indice * 3 + intdiv($indice, 10)) % 8;
    // los triángulos y las elipses dejan menos sitio dentro: el símbolo se encoge un poco
    $escala = in_array($forma, [8, 9], true) ? ' transform="translate(50 54) scale(0.8) translate(-50 -54)"' : '';
    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" width="100" height="100">'
        . silueta($forma, $color)
        . '<g' . $escala . '>' . simbolo($simbolo) . '</g>'
        . '</svg>' . "\n";
}

// Póster de vídeo 16:9 con botón de reproducción; la etiqueta EJEMPLO la pone la página en HTML
function poster(int $indice): string
{
    $color = COLORES_STAND[$indice % 4];
    $oscuro = AZUL_OSCURO;
    $b = BLANCO;
    $a = AMARILLO;
    $g = GRIS;
    // pequeña composición distinta por centro: bandas inclinadas y círculos
    $x = 40 + ($indice * 37) % 200;
    $r = 30 + ($indice * 11) % 50;
    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 180" width="320" height="180">'
        . "<rect x=\"0\" y=\"0\" width=\"320\" height=\"180\" fill=\"$color\"/>"
        . "<polygon points=\"0,180 0,110 320,60 320,180\" fill=\"$oscuro\" opacity=\"0.55\"/>"
        . "<circle cx=\"$x\" cy=\"40\" r=\"$r\" fill=\"$a\" opacity=\"0.22\"/>"
        . "<rect x=\"0\" y=\"160\" width=\"320\" height=\"20\" fill=\"$g\" opacity=\"0.5\"/>"
        . "<circle cx=\"160\" cy=\"88\" r=\"34\" fill=\"$b\" opacity=\"0.95\"/>"
        . "<polygon points=\"149,70 149,106 181,88\" fill=\"$oscuro\"/>"
        . '</svg>' . "\n";
}

$fallos = 0;
for ($i = 0; $i < 20; $i++) {
    $nombre = sprintf("ejemplo-%02d.svg", $i + 1);
    file_put_contents("$carpetaEmblemas/$nombre", emblema($i));
    file_put_contents("$carpetaPosters/$nombre", poster($i));
}

// Comprobación: los emblemas tienen que pasar el saneado de las subidas
require_once "$raiz/web/lib/subidas.php";
for ($i = 1; $i <= 20; $i++) {
    $ruta = sprintf("%s/ejemplo-%02d.svg", $carpetaEmblemas, $i);
    if (logo_svg_geometrico($ruta) === null) {
        fwrite(STDERR, "No pasa el saneado: $ruta\n");
        $fallos++;
    }
}
echo $fallos === 0 ? "20 emblemas y 20 pósters generados; todos los emblemas pasan el saneado.\n" : "$fallos emblemas no pasan el saneado.\n";
exit($fallos === 0 ? 0 : 1);
