<?php
// ficha del stand de una empresa simulada: empresa.php?id=N
require_once "config.php";
require_once "funciones.php";

$id = isset($_GET["id"]) ? (int) $_GET["id"] : 0;
$empresa = buscarEmpresa($id);
if ($empresa == null) {
    http_response_code(404);
}
$tituloPagina = $empresa == null ? "Empresa no encontrada" : $empresa["nombre"];
require "header.php";
?>

      <section class="seccion pagina-empresas">
        <div class="container">
            <?php if ($empresa == null) { ?>
                <h2 class="titulo-seccion">No encontramos esa empresa</h2>
                <p class="subtitulo-seccion">Puede que el enlace sea antiguo.</p>
                <a class="btn btn-feria btn-feria-amarillo" href="empresas.php">Volver al directorio</a>
            <?php } else { ?>
            <a class="volver" href="empresas.php">&larr; Volver al directorio</a>
            <article class="ficha-empresa" data-anim="subir">
                <div class="empresa-logo ficha-logo">
                    <?php if ($empresa["logo"] != "" && file_exists(RUTA_WEB . CARPETA_IMG . $empresa["logo"])) { ?>
                        <img src="<?php echo CARPETA_IMG . $empresa["logo"]; ?>" alt="Logotipo de <?php echo $empresa["nombre"]; ?>">
                    <?php } else { ?>
                        <span aria-hidden="true"><?php echo $empresa["siglas"]; ?></span>
                    <?php } ?>
                </div>
                <div class="ficha-texto">
                    <span class="etiqueta">Empresa simulada</span>
                    <span class="etiqueta etiqueta-aviso">Ejemplo</span>
                    <h2 class="titulo-seccion"><?php echo $empresa["nombre"]; ?></h2>
                    <p class="empresa-centro"><?php echo $empresa["centro"]; ?> · <?php echo $empresa["sector"]; ?></p>
                    <p><?php echo $empresa["info"]; ?></p>
                    <?php if ($empresa["sala"] != "#") { ?>
                        <a class="btn btn-feria btn-feria-amarillo btn-grande" href="<?php echo $empresa["sala"]; ?>" target="_blank" rel="noopener">Entrar a la sala virtual</a>
                    <?php } else { ?>
                        <span class="btn btn-feria btn-feria-amarillo btn-grande disabled" aria-disabled="true">Sala virtual</span>
                        <p class="enlace-pendiente">Enlace por confirmar</p>
                    <?php } ?>
                </div>
            </article>
            <?php } ?>
        </div>
      </section>

<?php require "footer.php"; ?>
    </body>
</html>
