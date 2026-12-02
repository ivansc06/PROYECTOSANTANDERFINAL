<?php
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/consultas.php';
require_once __DIR__ . '/../lib/subidas.php';

$raizWeb = '../';
$cuenta = requiere_rol('empresa');
$centro = centro_de_usuario((int)$cuenta['id']);
$errores = [];
$campos = ['nombre', 'ciudad', 'siglas', 'descripcion', 'stand_color', 'stand_modelo', 'enlace_meet', 'web', 'telefono', 'email_contacto', 'direccion'];
$valores = $centro;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $centro) {
    if (!csrf_validar()) {
        http_response_code(403);
        $errores[] = 'No se ha podido validar el formulario. Recarga la página y vuelve a enviarlo.';
    } else {
        $datos = [];
        foreach ($campos as $campo) {
            $datos[$campo] = is_string($_POST[$campo] ?? null) ? trim($_POST[$campo]) : '';
        }
        $valores = array_replace($centro, $datos);
        [, $errores] = centro_validar($datos);
        $nuevoLogo = null;
        if (!$errores && ($_FILES['logo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $subida = subir_archivo($_FILES['logo'], 'logo');
            if ($subida['ok']) {
                $nuevoLogo = $datos['logo'] = $subida['id'];
            } else {
                $errores['logo'] = $subida['error'];
            }
        } elseif (($_POST['quitar_logo'] ?? '') === '1') {
            $datos['logo'] = null;
        }
        if (!$errores) {
            try {
                $resultado = centro_actualizar((int)$centro['id'], (int)$cuenta['id'], $datos);
                if ($resultado['ok']) {
                    $nuevoLogo = null;
                    if (array_key_exists('logo', $datos)) {
                        subida_borrar($resultado['logo_anterior'] ?? null);
                    }
                    flash('ok', 'Stand actualizado. Los cambios ya se ven en la ficha pública.');
                } else {
                    $errores = $resultado['errores'];
                }
            } finally {
                subida_borrar($nuevoLogo);
            }
            if (!$errores) {
                redirigir('panel.php');
            }
        }
    }
}
$tituloPagina = 'Mi stand';
require __DIR__ . '/../header.php';
?>
<section class="seccion"><div class="container">
    <h1 class="titulo-seccion">Mi stand</h1>
    <?php flash_mostrar(); ?>
    <?php if (!$centro): ?>
        <p>La organización tiene que asignarte un centro para editar el stand.</p>
    <?php else: ?>
        <p class="mb-4"><a class="btn btn-feria" href="../centro.php?id=<?= (int)$centro['id'] ?>">Ver el stand como visitante</a> <a class="btn btn-outline-primary" href="videos.php">Gestionar vídeos</a></p>
        <?php foreach ($errores as $mensaje): ?>
            <p class="alert alert-danger" role="alert"><?= h($mensaje) ?></p>
        <?php endforeach; ?>
        <form method="post" enctype="multipart/form-data" class="formulario">
            <?= csrf_campo() ?>
            <fieldset class="mb-4"><legend>Datos del centro</legend>
                <div class="row g-3">
                <?php foreach (['nombre' => ['Nombre público', 150], 'siglas' => ['Siglas', 20], 'ciudad' => ['Ciudad', 100]] as $campo => [$etiqueta, $max]): ?>
                    <div class="col-md-4"><label class="form-label" for="<?= $campo ?>"><?= $etiqueta ?></label>
                    <input class="form-control" id="<?= $campo ?>" name="<?= $campo ?>" value="<?= h($valores[$campo]) ?>" maxlength="<?= $max ?>" <?= $campo === 'nombre' ? 'required' : '' ?>></div>
                <?php endforeach; ?>
                <div class="col-12"><label class="form-label" for="descripcion">Presentación</label>
                <textarea class="form-control" id="descripcion" name="descripcion" rows="3" maxlength="2000"><?= h($valores['descripcion']) ?></textarea></div>
                </div>
            </fieldset>
            <fieldset class="mb-4"><legend>Diseño del stand</legend>
                <div class="row g-3">
                    <div class="col-md-4"><label class="form-label" for="stand_modelo">Modelo</label>
                    <select class="form-select" name="stand_modelo" id="stand_modelo">
                    <?php foreach (STAND_MODELOS as $id => $modelo): ?>
                        <option value="<?= $id ?>" <?= $valores['stand_modelo'] === $id ? 'selected' : '' ?>><?= $modelo ?></option>
                    <?php endforeach; ?>
                    </select></div>
                    <div class="col-md-3"><label class="form-label" for="stand_color">Color del stand</label>
                    <input class="form-control form-control-color" type="color" id="stand_color" name="stand_color" value="<?= h($valores['stand_color'] ?: '#1f5faf') ?>"></div>
                    <div class="col-md-5"><label class="form-label" for="logo">Logotipo</label>
                    <input class="form-control" type="file" id="logo" name="logo" accept=".png,.jpg,.jpeg,.webp,.svg" aria-describedby="ayuda-logo">
                    <small id="ayuda-logo">PNG, JPG, WebP o SVG geométrico. Máximo 1 MB.</small>
                    <?php if (subida_url($centro['logo'])): ?>
                        <div class="mt-2"><img width="54" height="54" style="object-fit:contain" src="../<?= h(subida_url($centro['logo'])) ?>" alt="Logo actual">
                        <label><input type="checkbox" name="quitar_logo" value="1"> Retirar el logotipo</label></div>
                    <?php endif; ?></div>
                </div>
            </fieldset>
            <fieldset class="mb-4"><legend>Reunión y contacto público</legend>
                <p>Usa los datos de contacto que el centro quiere publicar.</p>
                <div class="row g-3">
                <?php foreach (['enlace_meet'=>['Enlace de Google Meet','url',255], 'web'=>['Sitio web','url',255], 'telefono'=>['Teléfono','tel',20], 'email_contacto'=>['Correo del centro','email',254], 'direccion'=>['Dirección','text',255]] as $campo => [$etiqueta,$tipo,$max]): ?>
                    <div class="col-md-6"><label class="form-label" for="<?= $campo ?>"><?= $etiqueta ?></label>
                    <input class="form-control" id="<?= $campo ?>" name="<?= $campo ?>" type="<?= $tipo ?>" value="<?= h($valores[$campo]) ?>" maxlength="<?= $max ?>"></div>
                <?php endforeach; ?>
                </div>
            </fieldset>
            <button type="submit" class="btn btn-feria btn-feria-amarillo">Guardar cambios</button>
        </form>
    <?php endif; ?>
</div></section>
<?php require __DIR__ . '/../footer.php'; ?>
</body></html>
