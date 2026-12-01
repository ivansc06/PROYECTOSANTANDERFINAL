<!-- pie -->
      <footer class="pie">
        <?php if ($paginaActual == "index.php") { ?>
        <section class="creadores">
            <div class="container">
                <h2>Creadores</h2>
                <?php foreach ($creadores as $grupo => $personas) { ?>
                <h3><?php echo $grupo; ?></h3>
                <div class="rejilla-centros">
                    <?php foreach ($personas as $persona) { ?>
                    <article class="tarjeta-centro">
                        <?php if ($persona["avatar"] != "") { ?>
                            <div class="creador-avatar" role="img" aria-label="Avatar pixel art de <?php echo $persona["nombre"]; ?>" style="background-image:url('img/avatar/<?php echo $persona["avatar"]; ?>')"></div>
                        <?php } else { ?>
                            <div class="centro-imagen" aria-hidden="true"><?php echo $persona["siglas"]; ?></div>
                        <?php } ?>
                        <div class="centro-texto">
                            <h4><?php echo $persona["nombre"]; ?></h4>
                            <p class="centro-info"><?php echo $persona["papel"]; ?></p>
                        </div>
                    </article>
                    <?php } ?>
                </div>
                <?php } ?>
            </div>
        </section>
        <?php } ?>
        <div class="container">
            <div class="pie-enlaces">
                <?php foreach ($enlacesPie as $texto => $url) { ?>
                <a href="<?php echo $url; ?>"><?php echo $texto; ?></a>
                <?php } ?>
            </div>
            <p class="mb-1">&#9742; <?php echo $telefono; ?> · &#9993; <a href="mailto:<?php echo $correo; ?>"><?php echo $correo; ?></a></p>
            <p class="mb-0 pie-copy">&copy; <?php echo date("Y"); ?> <?php echo TITULO; ?></p>
        </div>
      </footer>

      <script src="bootstrap-5.3.8-dist/js/bootstrap.bundle.min.js"></script>
      <script src="asistente.js" defer></script>