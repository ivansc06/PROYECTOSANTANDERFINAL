<!-- pie -->
      </main>
      <footer class="pie">
        <?php if ($paginaActual == "index.php") { ?>
        <section class="creadores">
            <div class="container">
                <h2 class="titular-reel">Los <em>creadores</em></h2>
                <?php foreach ($creadores as $grupo => $personas) { ?>
                <?php
                    // solo salen los confirmados; si un grupo no tiene ninguno, se oculta entero
                    $confirmados = array();
                    foreach ($personas as $persona) {
                        if ($persona["nombre"] != "Por confirmar") {
                            $confirmados[] = $persona;
                        }
                    }
                    if (count($confirmados) == 0) {
                        continue;
                    }
                ?>
                <h3><?php echo $grupo; ?></h3>
                <div class="rejilla-centros" data-reel-cascada>
                    <?php foreach ($confirmados as $persona) { ?>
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
                <a href="<?= $raizWeb . h($url) ?>"><?php echo $texto; ?></a>
                <?php } ?>
            </div>
            <div class="pie-redes">
                <span>Síguenos en <strong>@FeriaLSBM</strong></span>
                <a href="<?php echo $redes["Instagram"]; ?>" target="_blank" rel="noopener" aria-label="Instagram de @FeriaLSBM (se abre en otra pestaña)">
                    <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/></svg>
                    <span>Instagram</span>
                </a>
                <a href="<?php echo $redes["TikTok"]; ?>" target="_blank" rel="noopener" aria-label="TikTok de @FeriaLSBM (se abre en otra pestaña)">
                    <svg viewBox="0 0 24 24" width="24" height="24" fill="currentColor" aria-hidden="true"><path d="M16.6 3a5.2 5.2 0 0 0 4 4.6v3.2a8.4 8.4 0 0 1-4-1.1v6.1a6.2 6.2 0 1 1-6.2-6.2c.3 0 .6 0 .9.1v3.3a3 3 0 1 0 2.1 2.8V3h3.2z"/></svg>
                    <span>TikTok</span>
                </a>
            </div>
            <p class="mb-0 pie-copy">&copy; <?php echo date("Y"); ?> <?php echo TITULO; ?></p>
        </div>
      </footer>

      <?php if (!empty($modoRobot) && function_exists("robot_mascota")) { ?>
      <!-- robot mascota con el menú de páginas (robot-guia.php, js/robot-mascota.js, css/inmersion.css) -->
      <?= robot_mascota($menu, $paginaMenu, $modoRobot, $raizWeb) ?>
      <script type="module" src="<?= $raizWeb ?>js/robot-mascota.js"></script>
      <?php } ?>

      <script src="<?= $raizWeb ?>bootstrap-5.3.8-dist/js/bootstrap.bundle.min.js"></script>
      <script src="<?= $raizWeb ?>asistente.js" defer></script>
      <!-- capa 3D: GSAP clásico (window.gsap) y luego los módulos de js/ -->
      <script src="<?= $raizWeb ?>vendor/gsap/gsap.min.js" defer></script>
      <script src="<?= $raizWeb ?>vendor/gsap/ScrollTrigger.min.js" defer></script>
      <!-- reels.js va antes que main.js: deja listo el estado inicial de las cascadas sin un fotograma de salto -->
      <script type="module" src="<?= $raizWeb ?>js/reels.js"></script>
      <script type="module" src="<?= $raizWeb ?>js/main.js"></script>