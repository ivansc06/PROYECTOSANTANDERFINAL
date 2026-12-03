<?php
$tituloPagina = "Concursos";
require "header.php";
require_once __DIR__ . "/robot-guia.php";

$piezas = [
    ['pitch', 'Una frase para convencer', 'Zaragoza', 'Concurso del centro · 2019', 'https://www.lasallesantoangel.es/wp-content/uploads/2019/10/2.-Estelas-octubre-2019.pdf#page=4', 'Santo Ángel propuso localizar siete frases en los pasillos del centro'],
    ['detras', 'Del boceto al cartel', 'Zaragoza', 'Premios Simón · Curso 2014/15', 'https://lasallesantoangel.es/wp-content/uploads/2018/10/tuvoz2014-15.pdf#page=50', 'Un alumno de Santo Ángel ganó el concurso de carteles de la Academia del Cine Aragonés'],
    ['spot', 'Tres pulsos, una historia', 'Santander', 'Certamen de relato corto', 'https://lasallesantander.es/index.php/noticias.html?PageSpeed=noscript&jjj=1488240400002&start=2435#:~:text=El%20colegio%20acoge%20fase%20local%20concurso%20redacci%C3%B3n', 'La Salle Santander acogió una fase local del certamen de relato corto de Coca-Cola'],
    ['socio', 'Dos ciudades, un socio', 'Zaragoza · Santander', 'Propuesta creativa del equipo para la feria', null, 'Cruce creativo propuesto por el equipo de la feria']
];
$totalPiezas = count($piezas);
?>

      <section class="seccion pagina-concursos">
        <div class="container">
            <div class="reel-cabecera">
                <div>
                    <?= titulo_pagina('Zona de <em>concursos</em>') ?>
                    <p class="reel-sub">Cuatro viñetas, un vídeo por categoría.</p>
                </div>
                <?= robot_guia("Desliza las viñetas y dale al play") ?>
            </div>

            <div class="pestanas" role="group" aria-label="Filtrar por categoría">
                <button type="button" class="pestana" data-cat="" aria-pressed="true">Todas</button>
                <?php foreach ($categorias as $clave => $cat) { ?>
                <button type="button" class="pestana" data-cat="<?php echo $clave; ?>" aria-pressed="false"><?php echo $cat["nombre"]; ?></button>
                <?php } ?>
            </div>

            <div class="categorias-info" id="categorias-info">
                <?php foreach ($categorias as $clave => $cat) { ?>
                <div class="categoria-info" data-cat="<?php echo $clave; ?>">
                    <h3><?php echo $cat["nombre"]; ?> <span class="hashtag"><?php echo $cat["hashtag"]; ?></span></h3>
                    <p><?php echo $cat["texto"]; ?> <strong><?php echo $cat["evalua"]; ?></strong></p>
                </div>
                <?php } ?>
            </div>

            <!-- Viñetas: sin JS (o con «reducir movimiento») se ven apiladas en rejilla; js/vinetas.js
                 las convierte en una tira horizontal con flechas, puntos, teclado, arrastre y swipe. -->
            <div class="vinetas" data-vinetas role="region" aria-roledescription="carrusel" aria-label="Vídeos de los concursos">
                <div class="vinetas-mando" hidden>
                    <button type="button" class="vinetas-flecha" data-vineta-ir="-1" aria-label="Viñeta anterior">
                        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M15 5l-7 7 7 7" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </button>
                    <p class="vinetas-contador" aria-live="polite"><b data-vineta-actual>01</b><span aria-hidden="true"> / </span><span class="visually-hidden"> de </span><span data-vineta-total><?= sprintf("%02d", $totalPiezas) ?></span></p>
                    <button type="button" class="vinetas-flecha" data-vineta-ir="1" aria-label="Viñeta siguiente">
                        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M9 5l7 7-7 7" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </button>
                </div>

                <div class="vinetas-pista" tabindex="0" role="group" aria-label="Tira de viñetas: usa las flechas del teclado para pasar">
                <?php foreach ($piezas as $n => [$clave, $titulo, $ciudad, $edicion, $fuente, $detalle]) {
                    // subtítulo grande palabra a palabra (decorativo: el título ya está debajo, en el h3)
                    $palabras = explode(" ", $titulo);
                    $subtitulo = "";
                    foreach ($palabras as $w => $palabra) {
                        $esClave = $w == count($palabras) - 1 ? ' class="clave"' : '';
                        $subtitulo .= '<span' . $esClave . ' style="--w:' . $w . '">' . h($palabra) . '</span> ';
                    }
                    // Vídeos generados con IA: .mp4 (suben por FTP). Si falta, se acepta un .webm antiguo.
                    $archivoVideo = "videos/concursos/" . $clave . ".mp4";
                    $posterVideo = "img/concursos/" . $clave . ".jpg";
                    $tipoVideo = "video/mp4";
                    if (!is_file(__DIR__ . "/" . $archivoVideo) && is_file(__DIR__ . "/videos/concursos/" . $clave . ".webm")) {
                        $archivoVideo = "videos/concursos/" . $clave . ".webm";
                        $tipoVideo = "video/webm";
                    }
                    $hayVideo = is_file(__DIR__ . "/" . $archivoVideo);
                    $numero = sprintf("%02d", $n + 1);
                ?>
                <article class="vineta video-tarjeta" data-categoria="<?= h($clave) ?>" aria-roledescription="viñeta" style="--giro:<?= $n % 2 ? '1.6deg' : '-1.6deg' ?>" aria-label="Viñeta <?= $n + 1 ?> de <?= $totalPiezas ?>: <?= h($categorias[$clave]["nombre"]) ?>">
                    <!-- marco de cómic: cartela con el número, vídeo 9:16 y subtítulo grande debajo -->
                    <div class="reel-movil vineta-marco" data-reel-loop>
                    <div class="rl-barra" aria-hidden="true">
                        <span class="vineta-num"><?= $numero ?></span>
                        <span class="reel-pastilla"><?= h($categorias[$clave]["hashtag"]) ?></span>
                    </div>
                    <div class="video-marco">
                        <?php if ($hayVideo) { ?>
                        <video controls playsinline preload="none" aria-label="<?= h($titulo) ?>" poster="<?= h($posterVideo) ?>">
                            <source src="<?= h($archivoVideo) ?>" type="<?= h($tipoVideo) ?>">
                        </video>
                        <?php } ?>
                        <div class="video-respaldo"<?= $hayVideo ? ' hidden' : '' ?>>
                            <img src="<?= h($posterVideo) ?>" alt="" loading="lazy">
                            <p role="status">Vídeo generado con IA · se emite durante la feria</p>
                        </div>
                    </div>
                    <p class="reel-subtitulos" aria-hidden="true"><?= trim($subtitulo) ?></p>
                    <p class="vineta-ia" aria-hidden="true">Vídeo generado con IA</p>
                    </div>
                    <div class="video-texto">
                        <span class="etiqueta"><?= $categorias[$clave]["nombre"] ?></span>
                        <h3 class="visually-hidden"><?= htmlspecialchars($titulo) ?></h3>
                        <p><?= htmlspecialchars($detalle) ?>.</p>
                        <p class="empresa-centro"><?= htmlspecialchars($edicion) ?></p>
                        <p class="video-meta"><?= $ciudad ?> · 8 s · Vídeo generado con IA</p>
                        <?php if ($fuente !== null) { ?>
                        <a href="<?= h($fuente) ?>">Ver publicación del centro</a>
                        <?php } ?>
                    </div>
                </article>
                <?php } ?>
                </div>

                <div class="vinetas-puntos" hidden>
                    <?php foreach ($piezas as $n => $pieza) { ?>
                    <button type="button" class="vinetas-punto" data-vineta-punto="<?= $n ?>" aria-label="Ir a la viñeta <?= $n + 1 ?>: <?= h($categorias[$pieza[0]]["nombre"]) ?>"></button>
                    <?php } ?>
                </div>

                <!-- estrella de la marca con su estela: sigue a la viñeta que se va (solo con JS y movimiento) -->
                <div class="vinetas-estela" aria-hidden="true">
                    <span class="ve-rastro"></span>
                    <span class="ve-halo"></span>
                    <svg class="ve-estrella" viewBox="0 0 100 100" focusable="false"><polygon points="50,6 61,38 95,38 67,58 78,92 50,71 22,92 33,58 5,38 39,38" stroke-width="5" stroke-linejoin="round"/><circle cx="50" cy="52" r="9"/></svg>
                </div>
            </div>
        </div>
      </section>

<?php require "footer.php"; ?>

      <script type="module" src="js/vinetas.js"></script>
    </body>
</html>
