<?php
$tituloPagina = "Empresas";
require "header.php";
require_once "mercadillo-puesto.php";
require_once __DIR__ . "/robot-guia.php";

$empresas = leerEmpresas();
$centros = leerCentros();

// los puestos anfitriones (Santo Ángel y Santander) abren el mercadillo; el resto, en su orden
usort($empresas, function ($a, $b) {
    $anfA = mc_anfitrion($a["centro"]) ? 0 : 1;
    $anfB = mc_anfitrion($b["centro"]) ? 0 : 1;
    return $anfA == $anfB ? $a["id"] - $b["id"] : $anfA - $anfB;
});

// colegios del filtro: los de centros.txt y, detrás, los que solo salen en empresas.txt
$colegios = array();
foreach ($centros as $centro) {
    $colegios[] = $centro["nombre"];
}
foreach ($empresas as $empresa) {
    if ($empresa["centro"] != "" && !in_array($empresa["centro"], $colegios)) {
        $colegios[] = $empresa["centro"];
    }
}
?>

      <section class="seccion pagina-empresas pagina-mercadillo">
        <div class="container">
            <div class="reel-cabecera">
                <div>
                    <?= titulo_pagina('El <em>mercadillo</em> de empresas') ?>
                    <p class="reel-sub">Un puesto por empresa simulada, creada por alumnos La Salle.</p>
                </div>
                <?= robot_guia("Elige un puesto y entra") ?>
            </div>

            <form class="filtros mc-filtros" role="search" onsubmit="return false;">
                <div class="filtro">
                    <label for="buscador">Buscar empresa</label>
                    <input type="search" id="buscador" placeholder="Nombre, sector o descripción" autocomplete="off">
                </div>
                <div class="filtro">
                    <label for="filtro-centro">Colegio</label>
                    <select id="filtro-centro">
                        <option value="">Todos los colegios</option>
                        <?php foreach ($colegios as $colegio) { ?>
                        <option value="<?php echo $colegio; ?>"><?php echo $colegio; ?></option>
                        <?php } ?>
                    </select>
                </div>
                <div class="mc-vistas" role="group" aria-label="Cómo ver el mercadillo" hidden>
                    <button type="button" class="mc-vista" data-vista="plaza" aria-pressed="true">Plaza</button>
                    <button type="button" class="mc-vista" data-vista="tarjetas" aria-pressed="false">Tarjetas</button>
                </div>
            </form>
            <p class="resultados" id="resultados" role="status" aria-live="polite"><?php echo count($empresas) == 1 ? "1 empresa" : count($empresas) . " empresas"; ?></p>

            <?php if (count($empresas) == 0) { ?>
                <p>El directorio de empresas se publica en esta página.</p>
            <?php } else { ?>
            <div class="mercado" id="mercado" data-mercado data-reel-cascada data-reel-loop>
                <?php foreach ($empresas as $n => $empresa) { ?>
                <?php
                    $anfitrion = mc_anfitrion($empresa["centro"]);
                    $ficha = "empresa.php?id=" . $empresa["id"];
                ?>
                <article class="puesto sector-<?php echo mc_color($empresa["sector"]); ?><?php echo $anfitrion ? " anfitrion" : ""; ?>" data-nombre="<?php echo $empresa["nombre"]; ?>" data-centro="<?php echo $empresa["centro"]; ?>" data-sector="<?php echo $empresa["sector"]; ?>" data-info="<?php echo $empresa["info"]; ?>">
                    <?php echo mc_cartel($empresa, "h3", $ficha); ?>
                    <?php echo mc_escena($n); ?>
                    <div class="puesto-placa">
                        <p class="puesto-etiquetas">
                            <span class="etiqueta">Empresa simulada</span>
                            <?php if ($anfitrion) { ?><span class="mc-anfitrion">Anfitrión</span><?php } ?>
                        </p>
                        <p class="puesto-meta"><span class="mc-sector"><?php echo $empresa["sector"]; ?></span> <span class="puesto-centro"><?php echo $empresa["centro"]; ?></span></p>
                        <p class="puesto-desc"><?php echo $empresa["info"]; ?></p>
                        <div class="puesto-acciones">
                            <?php if ($empresa["proyecto"] != "") { ?>
                                <a class="mc-btn mc-btn-proyecto" href="<?php echo $empresa["proyecto"]; ?>" target="_blank" rel="noopener noreferrer">Ver el proyecto del centro <span aria-hidden="true">&#8599;</span><span class="visually-hidden"> de <?php echo $empresa["nombre"]; ?><?php echo $empresa["fuente"] != "" ? ": " . $empresa["fuente"] : ""; ?>. Se abre en otra pestaña</span></a>
                            <?php } ?>
                            <?php if ($empresa["sala"] != "#") { ?>
                                <a class="mc-btn mc-btn-borde" href="<?php echo $empresa["sala"]; ?>" target="_blank" rel="noopener noreferrer">Entrar al stand (sala virtual)<span class="visually-hidden"> de <?php echo $empresa["nombre"]; ?>, se abre en otra pestaña</span></a>
                            <?php } else { ?>
                                <a class="mc-btn mc-btn-borde" href="<?php echo $ficha; ?>">Ver el stand<span class="visually-hidden"> de <?php echo $empresa["nombre"]; ?></span></a>
                            <?php } ?>
                        </div>
                    </div>
                </article>
                <?php } ?>
            </div>
            <?php } ?>
            <p class="sin-resultados" id="sin-resultados" hidden>No hay empresas que coincidan con la búsqueda.</p>
        </div>
      </section>

<?php require "footer.php"; ?>
      <script type="module" src="js/mercadillo.js"></script>
    </body>
</html>
