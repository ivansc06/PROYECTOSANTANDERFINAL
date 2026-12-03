<?php
// ficha del stand de una empresa simulada: empresa.php?id=N
require_once "config.php";
require_once "funciones.php";
require_once "mercadillo-puesto.php";

$id = isset($_GET["id"]) ? (int) $_GET["id"] : 0;
$empresa = buscarEmpresa($id);
if ($empresa == null) {
    http_response_code(404);
}
$tituloPagina = $empresa == null ? "Empresa no encontrada" : $empresa["nombre"];
require "header.php";
?>

      <section class="seccion pagina-empresas pagina-mercadillo">
        <div class="container">
            <?php if ($empresa == null) { ?>
                <h2 class="titulo-seccion">No encontramos esa empresa</h2>
                <p class="subtitulo-seccion">Puede que el enlace sea antiguo.</p>
                <a class="mc-btn" href="empresas.php">Volver al mercadillo</a>
            <?php } else { ?>
            <?php
                $anfitrion = mc_anfitrion($empresa["centro"]);
                // la fuente puede ser un enlace o un texto
                $fuente = $empresa["fuente"];
                $fuenteEsEnlace = preg_match("#^https?://#i", html_entity_decode($fuente)) && filter_var(html_entity_decode($fuente), FILTER_VALIDATE_URL);
            ?>
            <a class="volver" href="empresas.php">&larr; Volver al mercadillo</a>
            <article class="ficha-mercado puesto sector-<?php echo mc_color($empresa["sector"]); ?><?php echo $anfitrion ? " anfitrion" : ""; ?>" data-anim="subir">
                <div class="ficha-mercado-plaza">
                    <?php echo mc_cartel($empresa, "", ""); ?>
                    <?php echo mc_escena($empresa["id"]); ?>
                </div>
                <div class="ficha-texto">
                    <p class="puesto-etiquetas">
                        <span class="etiqueta">Empresa simulada</span>
                        <?php if ($anfitrion) { ?><span class="mc-anfitrion">Anfitrión</span><?php } ?>
                    </p>
                    <h2 class="titulo-seccion"><?php echo $empresa["nombre"]; ?></h2>
                    <p class="puesto-meta"><span class="mc-sector"><?php echo $empresa["sector"]; ?></span> <span class="puesto-centro"><?php echo $empresa["centro"]; ?></span></p>
                    <p class="ficha-desc"><?php echo $empresa["info"]; ?></p>
                    <div class="puesto-acciones">
                        <?php if ($empresa["proyecto"] != "") { ?>
                            <a class="mc-btn mc-btn-proyecto mc-btn-grande" href="<?php echo $empresa["proyecto"]; ?>" target="_blank" rel="noopener noreferrer">Ver el proyecto del centro <span aria-hidden="true">&#8599;</span><span class="visually-hidden">. Se abre en otra pestaña</span></a>
                        <?php } ?>
                        <?php if ($empresa["sala"] != "#") { ?>
                            <a class="mc-btn mc-btn-borde mc-btn-grande" href="<?php echo $empresa["sala"]; ?>" target="_blank" rel="noopener noreferrer">Entrar al stand (sala virtual)<span class="visually-hidden">, se abre en otra pestaña</span></a>
                        <?php } ?>
                    </div>
                    <?php if ($fuente != "") { ?>
                        <p class="ficha-fuente">Fuente:
                            <?php if ($fuenteEsEnlace) { ?>
                                <a href="<?php echo $fuente; ?>" target="_blank" rel="noopener noreferrer"><?php echo h(parse_url(html_entity_decode($fuente), PHP_URL_HOST)); ?><span class="visually-hidden"> (se abre en otra pestaña)</span></a>
                            <?php } else { ?>
                                <?php echo $fuente; ?>
                            <?php } ?>
                        </p>
                    <?php } ?>
                </div>
            </article>
            <?php } ?>
        </div>
      </section>

<?php require "footer.php"; ?>
      <script type="module" src="js/mercadillo.js"></script>
    </body>
</html>
