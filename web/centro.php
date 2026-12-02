<?php
require_once __DIR__ . '/lib/consultas.php';
require_once __DIR__ . '/lib/subidas.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$stand = $id ? centro_por_id($id) : null;
$tituloPagina = 'Stand del centro';
if (!$stand) {
    http_response_code(404);
} else {
    $modelo = centro_stand_modelo($stand);
    $color = preg_match('/^#[a-f0-9]{6}$/iD', (string)$stand['stand_color']) ? $stand['stand_color'] : '#1f5faf';
    $logo = subida_url($stand['logo']) ?: emblema_ejemplo($stand);
    $videosStand = videos_de_centro((int)$stand['id']);
}
require __DIR__ . '/header.php';
?>
<section class="seccion"><div class="container">
    <a class="volver" href="centros.php">← Centros participantes</a>
    <?php if (!$stand): ?>
        <h1 class="titulo-seccion">Stand no encontrado</h1>
        <p>Consulta el directorio para localizar el centro.</p>
    <?php else: ?>
        <article class="ficha-empresa stand-ficha">
            <div class="stand-maqueta stand-<?= h($modelo) ?>" style="--acento-stand:<?= h($color) ?>" data-tilt="4" aria-hidden="true">
                <div class="stand-muro"></div>
                <div class="stand-frontal">
                <?php if ($logo): ?><img src="<?= h($logo) ?>" alt="">
                <?php else: ?><b><?= h($stand['siglas'] ?: str_pad((string)$stand['id'], 2, '0', STR_PAD_LEFT)) ?></b><?php endif; ?>
                </div>
                <div class="stand-mostrad"></div>
            </div>
            <div class="ficha-texto">
                <?php if ($stand['ejemplo']): ?><span class="etiqueta etiqueta-aviso">EJEMPLO</span><?php endif; ?>
                <h1 class="titulo-seccion"><?= h($stand['nombre']) ?></h1>
                <?php if ($stand['ciudad']): ?><p class="empresa-centro"><?= h($stand['ciudad']) ?></p><?php endif; ?>
                <p><?= nl2br(h($stand['descripcion'] ?: 'Presentación del centro PENDIENTE.')) ?></p>
                <?php if (preg_match('~^https://meet\.google\.com/[a-z]{3}-[a-z]{4}-[a-z]{3}$~D', (string)$stand['enlace_meet'])): ?>
                    <a class="btn btn-feria btn-feria-amarillo" href="<?= h($stand['enlace_meet']) ?>" target="_blank" rel="noopener noreferrer">Entrar en Google Meet</a>
                <?php else: ?><p class="enlace-pendiente">Sala virtual PENDIENTE.</p><?php endif; ?>
            </div>
        </article>
        <div class="row gy-4 mt-2">
            <section class="col-lg-5"><h2>Contacto del centro</h2>
                <dl>
                <?php if ($stand['direccion']): ?><dt>Dirección</dt><dd><?= h($stand['direccion']) ?></dd><?php endif; ?>
                <?php if ($stand['telefono']): ?><dt>Teléfono</dt><dd><a href="tel:<?= h($stand['telefono']) ?>"><?= h($stand['telefono']) ?></a></dd><?php endif; ?>
                <?php if ($stand['email_contacto']): ?><dt>Correo</dt><dd><a href="mailto:<?= h($stand['email_contacto']) ?>"><?= h($stand['email_contacto']) ?></a></dd><?php endif; ?>
                <?php if (url_http_valida((string)$stand['web'])): ?><dt>Sitio web</dt><dd><a href="<?= h($stand['web']) ?>" target="_blank" rel="noopener noreferrer">Visitar la web del centro</a></dd><?php endif; ?>
                </dl>
                <?php if (!$stand['direccion'] && !$stand['telefono'] && !$stand['email_contacto'] && !$stand['web']): ?><p>Datos de contacto PENDIENTES.</p><?php endif; ?>
            </section>
            <section class="col-lg-7"><h2>Vídeos del stand</h2>
                <?php if (!$videosStand): ?><p>PENDIENTE de vídeos publicados.</p><?php endif; ?>
                <?php foreach ($videosStand as $video):
                    $archivo = subida_url($video['ruta']);
                    $enlace = enlace_video_publico((string)$video['enlace_externo']);
                ?>
                    <article class="mb-3"><h3 class="h5"><?= h($video['titulo']) ?></h3>
                    <?php if ($archivo): ?><video class="w-100 rounded" controls playsinline preload="metadata" src="<?= h($archivo) ?>" aria-label="<?= h($video['titulo']) ?>"></video>
                    <?php elseif ($enlace): ?><a href="<?= h($enlace) ?>" target="_blank" rel="noopener noreferrer">Ver vídeo en <?= str_starts_with($enlace, 'https://vimeo.com/') ? 'Vimeo' : 'YouTube' ?></a>
                    <?php elseif ($muestra = video_ejemplo($stand)): ?>
                        <figure class="video-ejemplo position-relative m-0">
                            <img class="w-100 rounded" src="<?= h($muestra['poster']) ?>" alt="Póster de un vídeo de ejemplo" width="320" height="180" loading="lazy">
                            <span class="etiqueta etiqueta-aviso position-absolute top-0 start-0 m-2">EJEMPLO</span>
                            <figcaption class="mt-2 small">Vídeo de muestra, no es del centro. <?php if ($muestra['reel']): ?><a class="btn btn-feria btn-sm" href="<?= h($muestra['reel']) ?>" target="_blank" rel="noopener">Ver vídeo de ejemplo</a><?php else: ?>El vídeo de ejemplo no está disponible en este servidor.<?php endif; ?></figcaption>
                        </figure>
                    <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </section>
        </div>
    <?php endif; ?>
</div></section>
<?php require __DIR__ . '/footer.php'; ?>
</body></html>
