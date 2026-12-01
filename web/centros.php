<?php
$tituloPagina = "Centros";
require "header.php";

$centros = leerCentros();
$ciudades = leerCiudades($centros);
?>

      <section class="seccion pagina-centros">
        <div class="container">
            <h2 class="titulo-seccion">Centros participantes</h2>
            <?php if (count($centros) == 0) { ?>
                <p class="subtitulo-seccion">Listado de centros pendiente de confirmación.</p>
            <?php } else { ?>
            <p class="subtitulo-seccion">
                <?php echo count($centros); ?> centros de <?php echo count($ciudades); ?> ciudades
                (<?php echo implode(", ", $ciudades); ?>).
            </p>
            <?php } ?>

            <div class="rejilla-centros">
                <?php foreach ($centros as $centro) { ?>
                <article class="tarjeta-centro">
                    <?php if ($centro["imagen"] != "" && file_exists(CARPETA_IMG . $centro["imagen"])) { ?>
                        <?php $esLogo = substr($centro["imagen"], -4) == ".png"; ?>
                        <img class="centro-imagen<?php echo $esLogo ? " logo" : ""; ?>" src="<?php echo CARPETA_IMG . $centro["imagen"]; ?>" alt="<?php echo $centro["nombre"]; ?>">
                    <?php } else { ?>
                        <div class="centro-imagen" aria-hidden="true"><?php echo $centro["siglas"]; ?></div>
                    <?php } ?>
                    <div class="centro-texto">
                        <h3><?php echo $centro["nombre"]; ?></h3>
                        <p class="centro-ciudad"><?php echo $centro["ciudad"]; ?></p>
                        <!-- el pie en dos lineas: tipo de centro y enseñanzas -->
                        <p class="centro-info"><?php echo preg_replace("/\. /", ".<br>", $centro["info"], 1); ?></p>
                        <?php if ($centro["url"] != "#") { ?>
                            <a href="<?php echo $centro["url"]; ?>" class="btn-perfil" target="_blank" rel="noopener">Ver perfil</a>
                        <?php } ?>
                    </div>
                </article>
                <?php } ?>
            </div>
        </div>
      </section>

<?php require "footer.php"; ?>
    </body>
</html>