<?php
// parte de arriba que se repite en todas las paginas
require_once __DIR__ . "/config.php";
require_once __DIR__ . "/lib/seguridad.php";
require_once __DIR__ . "/lib/auth.php";
$raizWeb = $raizWeb ?? "";
$sesionFeria = usuario_actual();
require_once __DIR__ . "/funciones.php";

// nombre de la pagina en la que estamos (para marcar el menu)
$paginaActual = basename($_SERVER["PHP_SELF"]);
// la ficha de una empresa marca "Empresas" en el menu
$paginaMenu = $paginaActual == "empresa.php" ? "empresas.php" : $paginaActual;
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
        <link rel="icon" type="image/png" href="<?= $raizWeb ?>img/estrella-lasalle.png">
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
    <body>
      <a class="saltar" href="#contenido">Saltar al contenido</a>

      <!-- menu -->
      <nav class="navbar navbar-expand-lg navbar-feria sticky-top">
        <div class="container">
            <a class="navbar-brand" href="<?= $raizWeb ?>index.php"><img src="<?= $raizWeb ?>img/marca-brujula.svg" alt="" width="34" height="34" class="me-2">Business Match</a>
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
                    <li class="nav-item ms-lg-2"><a class="btn btn-feria btn-feria-amarillo" href="<?= $raizWeb . ($sesionFeria ? 'mi-cuenta.php' : 'login.php') ?>"><?= $sesionFeria ? 'Mi cuenta' : 'Acceder' ?></a></li>
                </ul>
            </div>
        </div>
      </nav>
      <main id="contenido" tabindex="-1">