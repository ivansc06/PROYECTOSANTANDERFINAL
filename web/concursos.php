<?php
$tituloPagina = "Concursos";
require "header.php";

$piezas = [
    ['pitch', 'Una frase cambia el pasillo', 'Zaragoza', 'Concurso del centro · 2019', 'https://www.lasallesantoangel.es/wp-content/uploads/2019/10/2.-Estelas-octubre-2019.pdf#page=4', 'Santo Ángel propuso localizar siete frases en los pasillos del centro'],
    ['detras', 'Del boceto al cartel', 'Zaragoza', 'Premios Simón · Curso 2014/15', 'https://lasallesantoangel.es/wp-content/uploads/2018/10/tuvoz2014-15.pdf#page=50', 'Un alumno de Santo Ángel ganó el concurso de carteles de la Academia del Cine Aragonés'],
    ['spot', 'Un relato en tres pulsos', 'Santander', 'Certamen de relato corto', 'https://lasallesantander.es/index.php/noticias.html?PageSpeed=noscript&jjj=1488240400002&start=2435#:~:text=El%20colegio%20acoge%20fase%20local%20concurso%20redacci%C3%B3n', 'La Salle Santander acogió una fase local del certamen de relato corto de Coca-Cola'],
    ['socio', 'Dos ciudades, una historia', 'Zaragoza · Santander', 'Propuesta creativa del equipo para la feria', null, 'Cruce creativo propuesto por el equipo de la feria']
];
?>

      <section class="seccion pagina-concursos">
        <div class="container">
            <h2 class="titulo-seccion" data-anim="subir">Zona de concursos</h2>
            <p class="subtitulo-seccion">Cuatro piezas de animación creadas para la feria. Descubre los certámenes que las inspiran y el reto que proponemos entre Zaragoza y Santander.</p>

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

            <div class="rejilla-videos">
                <?php foreach ($piezas as [$clave, $titulo, $ciudad, $edicion, $fuente, $detalle]) {
                    $archivoVideo = "videos/concursos/" . $clave . ".webm";
                    $posterVideo = "img/concursos/" . $clave . ".jpg";
                    $hayVideo = is_file(__DIR__ . "/" . $archivoVideo);
                ?>
                <article class="video-tarjeta" data-anim="subir" data-categoria="<?= h($clave) ?>">
                    <div class="video-marco">
                        <?php if ($hayVideo) { ?>
                        <video controls playsinline preload="none" aria-label="<?= h($titulo) ?>" poster="<?= h($posterVideo) ?>">
                            <source src="<?= h($archivoVideo) ?>" type="video/webm">
                        </video>
                        <?php } ?>
                        <div class="video-respaldo"<?= $hayVideo ? ' hidden' : '' ?>>
                            <img src="<?= h($posterVideo) ?>" alt="" loading="lazy">
                            <p role="status">El vídeo no está disponible en este momento.</p>
                        </div>
                    </div>
                    <div class="video-texto">
                        <span class="etiqueta"><?= $categorias[$clave]["nombre"] ?></span>
                        <h3><?= htmlspecialchars($titulo) ?></h3>
                        <p><?= htmlspecialchars($detalle) ?>.</p>
                        <p class="empresa-centro"><?= htmlspecialchars($edicion) ?></p>
                        <p class="video-meta"><?= $ciudad ?> · 8 s · Animación creada con código e IA</p>
                        <?php if ($fuente !== null) { ?>
                        <a href="<?= h($fuente) ?>">Ver publicación del centro</a>
                        <?php } ?>
                    </div>
                </article>
                <?php } ?>
            </div>
        </div>
      </section>

<?php require "footer.php"; ?>

      <script>
        // pestanas por categoria, sin recargar
        var botones = document.querySelectorAll(".pestana");
        var videos = document.querySelectorAll(".video-tarjeta");
        var infos = document.querySelectorAll(".categoria-info");

        // Al fallar el archivo o el formato, conserva el póster y el contexto del concurso.
        document.querySelectorAll(".video-marco video").forEach(function (video) {
            var respaldo = video.nextElementSibling;
            function mostrarRespaldo() {
                video.hidden = true;
                respaldo.hidden = false;
            }
            video.addEventListener("error", mostrarRespaldo);
            video.querySelector("source").addEventListener("error", mostrarRespaldo);
        });

        function elegir(cat) {
            for (var i = 0; i < botones.length; i++) {
                botones[i].setAttribute("aria-pressed", botones[i].getAttribute("data-cat") == cat ? "true" : "false");
            }
            for (var j = 0; j < videos.length; j++) {
                videos[j].hidden = cat != "" && videos[j].getAttribute("data-categoria") != cat;
                if (videos[j].hidden) {
                    var v = videos[j].querySelector("video");
                    if (v) {
                        v.pause();
                    }
                }
            }
            for (var k = 0; k < infos.length; k++) {
                infos[k].hidden = infos[k].getAttribute("data-cat") != cat;
            }
        }
        for (var b = 0; b < botones.length; b++) {
            botones[b].addEventListener("click", function () {
                elegir(this.getAttribute("data-cat"));
            });
        }
        elegir("");
      </script>
    </body>
</html>
