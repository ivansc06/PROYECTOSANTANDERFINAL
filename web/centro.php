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
    $logo = subida_url($stand['logo']) ?: emblema_centro($stand);
    $videosStand = videos_de_centro((int)$stand['id']);
    $foto = (string) ($stand['imagen'] ?? '');
    $foto = ($foto !== '' && preg_match('~^img/[A-Za-z0-9_./-]+$~D', $foto) && is_file(__DIR__ . '/' . $foto)) ? $foto : '';
}
require __DIR__ . '/header.php';
?>
<section class="seccion"><div class="container">
    <a class="volver" href="centros.php">← Centros participantes</a>
    <?php if (!$stand): ?>
        <h1 class="titulo-seccion">Stand no encontrado</h1>
        <p>Consulta el directorio para localizar el centro.</p>
    <?php else: ?>
        <article class="ficha-empresa stand-ficha cm-ficha<?= centro_es_anfitrion($stand) ? ' cm-ficha-anfitrion' : '' ?>">
            <div class="cm-frente" aria-hidden="true"><span class="cm-etiqueta"><?= h($stand['siglas'] ?: str_pad((string)$stand['id'], 2, '0', STR_PAD_LEFT)) ?></span><span class="cm-tirador"></span></div>
            <div class="stand-maqueta stand-<?= h($modelo) ?>" style="--acento-stand:<?= h($color) ?>" data-tilt="4" aria-hidden="true">
                <div class="stand-muro"></div>
                <div class="stand-frontal">
                <?php if ($logo): ?><img src="<?= h($logo) ?>" alt="">
                <?php else: ?><b><?= h($stand['siglas'] ?: str_pad((string)$stand['id'], 2, '0', STR_PAD_LEFT)) ?></b><?php endif; ?>
                </div>
                <div class="stand-mostrad"></div>
            </div>
            <div class="ficha-texto">
                <?php if (centro_es_anfitrion($stand)): ?><span class="cf-insignia cf-insignia-ficha"><img src="img/estrella-lasalle.svg" alt="" width="22" height="22">Anfitrión</span><?php endif; ?>
                <h1 class="titulo-seccion"><?= h($stand['nombre']) ?></h1>
                <?php if ($stand['ciudad']): ?><p class="empresa-centro"><?= h($stand['ciudad']) ?></p><?php endif; ?>
                <?php if ($stand['descripcion']): ?><p><?= nl2br(h($stand['descripcion'])) ?></p><?php endif; ?>
                <?php if (preg_match('~^https://meet\.google\.com/[a-z]{3}-[a-z]{4}-[a-z]{3}$~D', (string)$stand['enlace_meet'])): ?>
                    <a class="btn btn-feria btn-feria-amarillo" href="<?= h($stand['enlace_meet']) ?>" target="_blank" rel="noopener noreferrer">Entrar en Google Meet</a>
                <?php endif; ?>
                <?php if ($foto !== ''): ?><img class="cf-foto-ficha" src="<?= h($foto) ?>" alt="Imagen de <?= h($stand['nombre']) ?>" loading="lazy" decoding="async"><?php endif; ?>
            </div>
        </article>
        <?php $hayContacto = $stand['direccion'] || $stand['telefono'] || $stand['email_contacto'] || url_http_valida((string)$stand['web']); ?>
        <?php if ($hayContacto || $videosStand): ?>
        <div class="row gy-4 mt-2">
            <?php if ($hayContacto): ?>
            <section class="col-lg-5"><h2>Contacto del centro</h2>
                <dl>
                <?php if ($stand['direccion']): ?><dt>Dirección</dt><dd><?= h($stand['direccion']) ?></dd><?php endif; ?>
                <?php if ($stand['telefono']): ?><dt>Teléfono</dt><dd><a href="tel:<?= h($stand['telefono']) ?>"><?= h($stand['telefono']) ?></a></dd><?php endif; ?>
                <?php if ($stand['email_contacto']): ?><dt>Correo</dt><dd><a href="mailto:<?= h($stand['email_contacto']) ?>"><?= h($stand['email_contacto']) ?></a></dd><?php endif; ?>
                <?php if (url_http_valida((string)$stand['web'])): ?><dt>Sitio web</dt><dd><a href="<?= h($stand['web']) ?>" target="_blank" rel="noopener noreferrer">Visitar la web del centro</a></dd><?php endif; ?>
                </dl>
            </section>
            <?php endif; ?>
            <?php if ($videosStand): ?>
            <section class="col-lg-7"><h2>Vídeos del stand</h2>
                <?php foreach ($videosStand as $video):
                    $archivo = subida_url($video['ruta']);
                    $enlace = enlace_video_publico((string)$video['enlace_externo']);
                ?>
                    <article class="mb-3"><h3 class="h5"><?= h($video['titulo']) ?></h3>
                    <?php if ($archivo): ?><video class="w-100 rounded" controls playsinline preload="metadata" src="<?= h($archivo) ?>" aria-label="<?= h($video['titulo']) ?>"></video>
                    <?php elseif ($enlace): ?><a href="<?= h($enlace) ?>" target="_blank" rel="noopener noreferrer">Ver vídeo en <?= str_starts_with($enlace, 'https://vimeo.com/') ? 'Vimeo' : 'YouTube' ?></a>
                    <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </section>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    <?php endif; ?>
</div></section>
<?php require __DIR__ . '/footer.php'; ?>
</body></html>
