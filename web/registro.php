<?php
require_once __DIR__ . '/lib/auth.php';
if (usuario_actual()) {
    redirigir('mi-cuenta.php');
}
$errores = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigir_csrf();
    $alta = registrar(campo_post('email'), campo_post('clave'), campo_post('mayor14'), null, campo_post('privacidad') === '1');
    if ($alta['ok']) {
        flash('ok', 'Cuenta creada. Ya puedes entrar. La organización verificará tu cuenta antes de que puedas votar.');
        redirigir('login.php');
    }
    $errores = $alta['errores'];
}
$tituloPagina = 'Registro de visitante';
require __DIR__ . '/header.php';
?>
<section class="seccion"><div class="container">
    <h1 class="titulo-seccion">Registro de visitante</h1>
    <p class="subtitulo-seccion">Crea tu cuenta para votar en la feria.</p>
    <div class="col-lg-6 mx-auto">
        <?php foreach ($errores as $error) { ?><p class="alert alert-danger" role="alert"><?= h($error) ?></p><?php } ?>
        <form class="formulario" method="post">
            <?= csrf_campo() ?>
            <label class="form-label" for="email">Correo electrónico</label>
            <input id="email" name="email" type="email" autocomplete="email" required maxlength="254" class="form-control mb-3" value="<?= h(campo_post('email')) ?>">
            <label class="form-label" for="clave">Contraseña</label>
            <input id="clave" name="clave" type="password" autocomplete="new-password" required minlength="<?= CLAVE_MIN ?>" aria-describedby="ayuda-clave" class="form-control">
            <p class="form-text mb-3" id="ayuda-clave">Al menos <?= CLAVE_MIN ?> caracteres.</p>
            <div class="form-check mb-2">
                <input class="form-check-input" id="edad" type="checkbox" name="mayor14" value="1" <?= campo_post('mayor14') === '1' ? 'checked' : '' ?> required>
                <label for="edad">Tengo 14 años o más.</label>
            </div>
            <div class="form-check mb-3">
                <input class="form-check-input" id="privacidad" type="checkbox" name="privacidad" value="1" <?= campo_post('privacidad') === '1' ? 'checked' : '' ?> required>
                <label for="privacidad">Consiento el uso de mis datos para gestionar mi cuenta y mis votos según la <a href="privacidad.php">política de privacidad</a>.</label>
            </div>
            <button type="submit" class="btn btn-feria">Crear cuenta</button>
        </form>
        <p class="mt-3">¿Ya tienes cuenta? <a href="login.php">Inicia sesión</a>.</p>
    </div>
</div></section>
<?php require __DIR__ . '/footer.php'; ?>
</body></html>
