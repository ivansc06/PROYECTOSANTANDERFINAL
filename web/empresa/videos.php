<?php
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/consultas.php';
require_once __DIR__ . '/../lib/subidas.php';

$raizWeb = '../';
$cuenta = requiere_rol('empresa');
$centro = centro_de_usuario((int)$cuenta['id']);
$errores = [];
$titulo = is_string($_POST['titulo'] ?? null) ? trim($_POST['titulo']) : '';
$enlace = is_string($_POST['enlace'] ?? null) ? trim($_POST['enlace']) : '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $centro) {
    if (!$_POST && !$_FILES && !empty($_SERVER['CONTENT_LENGTH'])) {
        http_response_code(413);
        $errores[] = 'La subida supera el límite del servidor. Prueba con un vídeo más pequeño.';
    } elseif (!csrf_validar()) {
        http_response_code(403);
        $errores[] = 'Recarga la página para volver a enviar el formulario.';
    } elseif (($_POST['accion'] ?? '') === 'retirar') {
        $id = filter_input(INPUT_POST, 'video_id', FILTER_VALIDATE_INT);
        $st = db()->prepare("SELECT v.ruta FROM videos v JOIN centros c ON c.id = v.centro_id WHERE v.id = ? AND c.usuario_id = ?");
        $st->execute([$id, $cuenta['id']]);
        $video = $st->fetch();
        $st = db()->prepare("DELETE FROM videos WHERE id = ? AND centro_id IN (SELECT id FROM centros WHERE usuario_id = ?)");
        $st->execute([$id, $cuenta['id']]);
        if ($video && $st->rowCount() === 1) {
            subida_borrar($video['ruta']);
            flash('ok', 'Vídeo retirado del stand.');
        }
        redirigir('videos.php');
    } else {
        $ruta = null;
        $hayArchivo = ($_FILES['video']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        if ($hayArchivo && $enlace !== '') {
            $errores[] = 'Elige un archivo o un enlace para este vídeo.';
        } elseif ($hayArchivo) {
            $subida = subir_archivo($_FILES['video'], 'video');
            if ($subida['ok']) {
                $ruta = $subida['id'];
            } else {
                $errores[] = $subida['error'];
            }
        }
        if (!$errores) {
            try {
                $resultado = video_agregar((int)$centro['id'], (int)$cuenta['id'], $titulo, $ruta, $enlace ?: null);
                if ($resultado['ok']) {
                    $ruta = null;
                    flash('ok', 'Vídeo enviado. La organización revisará su publicación.');
                } else {
                    $errores = $resultado['errores'];
                }
            } finally {
                subida_borrar($ruta);
            }
            if (!$errores) {
                redirigir('videos.php');
            }
        }
    }
}
$videosCentro = $centro ? videos_de_centro((int)$centro['id'], false) : [];
$tituloPagina = 'Vídeos de mi stand';
require __DIR__ . '/../header.php';
?>
<section class="seccion"><div class="container">
    <a class="volver" href="panel.php">← Volver a mi stand</a>
    <h1 class="titulo-seccion">Vídeos de mi stand</h1>
    <?php flash_mostrar(); ?>
    <?php foreach ($errores as $mensaje): ?>
        <p class="alert alert-danger" role="alert"><?= h($mensaje) ?></p>
    <?php endforeach; ?>
    <?php if (!$centro): ?>
        <p>La organización tiene que asignarte un centro para poder presentar vídeos.</p>
    <?php else: ?>
        <form class="formulario mb-4" method="post" enctype="multipart/form-data">
            <?= csrf_campo() ?>
            <label class="form-label" for="titulo">Título del vídeo</label>
            <input class="form-control mb-3" name="titulo" id="titulo" value="<?= h($titulo) ?>" maxlength="150" required>
            <fieldset><legend>Archivo o enlace</legend>
                <p>Elige una de las dos formas de presentar tu vídeo.</p>
                <label class="form-label" for="video">Archivo MP4</label>
                <input type="file" class="form-control" name="video" id="video" accept="video/mp4,.mp4" aria-describedby="ayuda-video">
                <small class="d-block mb-3" id="ayuda-video">Máximo 50 MB. PHP admite archivos de hasta <?= h(ini_get('upload_max_filesize')) ?>B y envíos completos de hasta <?= h(ini_get('post_max_size')) ?>B.</small>
                <label class="form-label" for="enlace">Enlace de YouTube o Vimeo</label>
                <input type="url" class="form-control mb-3" id="enlace" name="enlace" maxlength="255" value="<?= h($enlace) ?>">
            </fieldset>
            <button type="submit" class="btn btn-feria btn-feria-amarillo">Enviar a revisión</button>
        </form>
        <h2>Mis vídeos</h2>
        <?php if (!$videosCentro): ?><p>Aún no has presentado ningún vídeo.</p><?php endif; ?>
        <ul class="list-group">
        <?php foreach ($videosCentro as $video):
            $archivo = subida_url($video['ruta']);
            $destino = $archivo ? '../' . $archivo : enlace_video_publico((string)$video['enlace_externo']);
        ?>
            <li class="list-group-item d-flex flex-wrap gap-3 justify-content-between align-items-center">
                <div><strong><?= h($video['titulo']) ?></strong>
                <span class="etiqueta"><?= $video['aprobado'] ? 'Publicado' : 'Pendiente de revisión' ?></span>
                <?php if ($destino): ?><a href="<?= h($destino) ?>">Ver vídeo</a><?php endif; ?></div>
                <form method="post">
                    <?= csrf_campo() ?>
                    <input type="hidden" name="video_id" value="<?= (int)$video['id'] ?>">
                    <button class="btn btn-outline-danger" name="accion" value="retirar">Retirar</button>
                </form>
            </li>
        <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div></section>
<?php require __DIR__ . '/../footer.php'; ?>
</body></html>
