<?php
// parte de arriba que se repite en todas las paginas
require_once __DIR__ . "/config.php";
require_once __DIR__ . "/lib/seguridad.php";
require_once __DIR__ . "/lib/auth.php";
$raizWeb = $raizWeb ?? "";
$sesionFeria = usuario_actual();
require_once __DIR__ . "/funciones.php";
// robot guía y título con el colegio dibujado detrás (css/inmersion.css)
require_once __DIR__ . "/robot-guia.php";
require_once __DIR__ . "/titulo-pagina.php";

// nombre de la pagina en la que estamos (para marcar el menu)
$paginaActual = basename($_SERVER["PHP_SELF"]);
// la ficha de una empresa marca "Empresas" en el menu
$paginaMenu = $paginaActual == "empresa.php" ? "empresas.php" : $paginaActual;

// fondo de la pagina (css/fondos.css): "foto tono". Todas llevan el mismo tratamiento de color (el de centros);
// solo cambia la foto: fachada, noche, aula, pabellon, feria o nave. Cada pagina puede definir $fondoPagina antes del require
$fondosPorPagina = array(
    "index.php" => "portada",
    "programa.php" => "pabellon clara",
    "empresas.php" => "feria clara",
    "empresa.php" => "feria clara",
    "concursos.php" => "noche clara",
    "centros.php" => "fachada clara",
    "centro.php" => "fachada clara",
    "votar.php" => "aula clara",
    "foros.php" => "nave clara",
    "login.php" => "noche clara",
    "registro.php" => "fachada clara",
    "inscripcion.php" => "aula clara",
    "mi-cuenta.php" => "pabellon clara",
    "privacidad.php" => "aula clara",
);
// las paginas de admin/ y empresa/ tambien se llaman index.php, panel.php...: mandan sus carpetas
$fondosPorCarpeta = array("admin" => "nave clara", "empresa" => "feria clara");
$carpetaActual = basename(dirname($_SERVER["PHP_SELF"]));
if (isset($fondosPorCarpeta[$carpetaActual])) {
    $fondoDefecto = $fondosPorCarpeta[$carpetaActual];
} else {
    $fondoDefecto = $fondosPorPagina[$paginaActual] ?? "aula clara";
}
$fondoPagina = $fondoPagina ?? $fondoDefecto;
$claseFondo = "fondo-" . implode(" fondo-", explode(" ", $fondoPagina));
// páginas del menú (y sus fichas) donde el robot hace de mascota y abre la inmersión al bajar (js/robot-mascota.js)
$paginasRobot = array("programa.php", "empresas.php", "empresa.php", "concursos.php", "centros.php", "centro.php", "votar.php", "foros.php");
$modoRobot = "";
if ($carpetaActual !== "admin" && $carpetaActual !== "empresa") {
    $modoRobot = $paginaActual === "index.php" ? "portada" : (in_array($paginaActual, $paginasRobot, true) ? "pagina" : "");
}
if ($modoRobot === "pagina") {
    $claseFondo .= " pagina-robot";
}
?>
<!DOCTYPE html>
<html lang="es">
    <head>
        <title><?php echo h($tituloPagina); ?> - <?php echo TITULO; ?></title>
        <meta charset="UTF-8">
        <meta name="keywords" content="feria virtual, La Salle, Business Match, centros, empresas">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <link href="<?= $raizWeb ?>bootstrap-5.3.8-dist/css/bootstrap.min.css" rel="stylesheet">
        <link href="<?= $raizWeb ?>hola.css" rel="stylesheet" type="text/css">
        <link href="<?= $raizWeb ?>css/3d.css" rel="stylesheet">
        <link href="<?= $raizWeb ?>css/fondos.css" rel="stylesheet">
        <link href="<?= $raizWeb ?>css/mercadillo.css" rel="stylesheet">
        <link href="<?= $raizWeb ?>css/mapa.css" rel="stylesheet">
        <link href="<?= $raizWeb ?>css/centros-destacados.css" rel="stylesheet">
        <link href="<?= $raizWeb ?>css/reels.css" rel="stylesheet">
        <link href="<?= $raizWeb ?>css/inmersion.css" rel="stylesheet">
        <link href="<?= $raizWeb ?>css/vinetas.css" rel="stylesheet">
        <link href="<?= $raizWeb ?>css/cajon-metal.css" rel="stylesheet">
        <link href="<?= $raizWeb ?>css/usuario.css" rel="stylesheet"><script src="<?= $raizWeb ?>js/usuario.js" defer></script>
        <link rel="icon" type="image/svg+xml" href="<?= $raizWeb ?>img/favicon-constelacion.svg">
        <link rel="alternate icon" type="image/png" href="<?= $raizWeb ?>img/estrella-lasalle.png">
        <!-- módulos ES: nombres cortos para las librerías locales de vendor/ (ver js/LEEME.md) -->
        <script type="importmap">
        {
            "imports": {
                "three": "<?= $raizWeb ?>./vendor/three/build-min/three.module.js",
                "three/addons/": "<?= $raizWeb ?>./vendor/three/examples/jsm/",
                "lenis": "<?= $raizWeb ?>./vendor/lenis/lenis.mjs"
            }
        }
        </script>
        <script>
            // oculta lo que va a animarse mientras carga el JS (si falla, se enseña a los 3 s)
            if (!matchMedia("(prefers-reduced-motion: reduce)").matches) {
                document.documentElement.classList.add("js-anim");
                setTimeout(function () { if (!window.__animListo) document.documentElement.classList.remove("js-anim"); }, 3000);
            }
        </script>
    </head>
    <body class="<?= h($claseFondo) ?>">
      <a class="saltar" href="#contenido">Saltar al contenido</a>

      <!-- menu -->
      <nav class="navbar navbar-expand-lg navbar-feria sticky-top">
        <div class="container">
            <a class="navbar-brand" href="<?= $raizWeb ?>index.php"><!-- estrella de la constelación con brújula, sin contenedor (colores en css/inmersion.css; también en img/marca-constelacion*.svg) --><svg class="marca-estrella me-2" viewBox="0 0 100 100" width="40" height="40" focusable="false" aria-hidden="true"><circle class="me-anillo" cx="50" cy="52" r="43"/><path class="me-marcas" d="M50 95.5v-7M93.5 52h-7M6.5 52h7"/><polygon class="me-estrella" points="50,14 59.1,39.5 86.1,40.3 64.7,56.8 72.3,82.7 50,67.5 27.7,82.7 35.3,56.8 13.9,40.3 40.9,39.5"/><path class="me-aguja-s" d="M50 86L56.5 52H43.5Z"/><path class="me-aguja-n" d="M50 21L56.5 52H43.5Z"/><circle class="me-eje" cx="50" cy="52" r="3.4"/><circle class="me-nodo" cx="50" cy="14" r="5.6"/><circle class="me-nodo me-nodo-coral" cx="86.1" cy="40.3" r="5.6"/><circle class="me-nodo" cx="72.3" cy="82.7" r="5.6"/><circle class="me-nodo" cx="27.7" cy="82.7" r="5.6"/><circle class="me-nodo" cx="13.9" cy="40.3" r="5.6"/></svg>Business Match</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#MenuNav" aria-controls="MenuNav" aria-expanded="false" aria-label="Abrir menú">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="MenuNav">
                <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-1">
                    <?php foreach ($menu as $archivo => $texto) { ?>
                    <?php
                        $clase = "nav-link";
                        if ($archivo == $paginaMenu) {
                            $clase = "nav-link active";
                        }
                    ?>
                    <li class="nav-item"><a class="<?php echo $clase; ?>" href="<?= $raizWeb . h($archivo) ?>"><?php echo $texto; ?></a></li>
                    <?php } ?>
                    <?php require __DIR__ . "/menu-usuario.php"; // [FORMULARIOS] botón Acceder / menú de usuario ?>
                </ul>
            </div>
        </div>
      </nav>
      <main id="contenido" tabindex="-1">