<?php
$tituloPagina = "Foros";
require "header.php";
require_once __DIR__ . "/robot-guia.php";
?>

      <section class="seccion">
        <div class="container">
            <div class="reel-cabecera">
                <div>
                    <?= titulo_pagina('Foros de <em>otros años</em>') ?>
                    <p class="reel-sub">Lo mejor de la edición anterior.</p>
                </div>
                <?= robot_guia("Así fue la feria anterior") ?>
            </div>
            <div class="row g-4" data-reel-cascada>
                <?php foreach ($foros as $foro) { ?>
                <div class="col-12 col-sm-6 col-lg-4">
                    <div class="foro-tarjeta">
                        <?php if ($foro["imagen"] != "" && file_exists(RUTA_WEB . CARPETA_IMG . $foro["imagen"])) { ?>
                            <img class="foro-imagen" src="<?php echo CARPETA_IMG . $foro["imagen"]; ?>" alt="<?php echo $foro["titulo"]; ?>">
                        <?php } else { ?>
                            <div class="foro-imagen reel-foro-anio" aria-hidden="true"><?php echo $foro["anio"]; ?></div>
                        <?php } ?>
                        <div class="card-body">
                            <span class="foro-edicion"><?php echo $foro["tipo"]; ?> · <?php echo $foro["anio"]; ?></span>
                            <h3><?php echo $foro["titulo"]; ?></h3>
                            <p><?php echo $foro["texto"]; ?></p>
                        </div>
                    </div>
                </div>
                <?php } ?>
            </div>
        </div>
      </section>

<?php require "footer.php"; ?>
    </body>
</html>
