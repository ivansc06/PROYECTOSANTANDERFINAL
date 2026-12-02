<?php
require_once __DIR__ . '/lib/auth.php';
$cuenta = usuario_actual();
if ($cuenta) {
    redirigir(pagina_de_rol($cuenta['rol']));
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigir_csrf();
    $acceso = login(campo_post('email'), campo_post('clave'));
    if ($acceso['ok']) {
        redirigir(pagina_de_rol($acceso['usuario']['rol']));
    }
    $error = $acceso['error'];
}
$tituloPagina = 'Iniciar sesión';
require __DIR__ . '/header.php';
?>
<section class="seccion"><div class="container">
    <h1 class="titulo-seccion">Iniciar sesión</h1>
    <p class="subtitulo-seccion">Acceso para visitantes, expositores y organización.</p>
    <div class="col-lg-6 mx-auto">
        <?php flash_mostrar(); ?>
        <?php if ($error) { ?><p class="alert alert-danger" role="alert"><?= h($error) ?></p><?php } ?>
        <form method="post" class="formulario">
            <?= csrf_campo() ?>
            <label class="form-label" for="email">Correo electrónico</label>
            <input class="form-control mb-3" id="email" name="email" type="email" autocomplete="username" maxlength="254" required value="<?= h(campo_post('email')) ?>">
            <label class="form-label" for="clave">Contraseña</label>
            <input class="form-control mb-3" id="clave" name="clave" type="password" autocomplete="current-password" required>
            <button type="submit" class="btn btn-feria">Entrar</button>
        </form>
        <p class="mt-3">¿Vienes a visitar la feria? <a href="registro.php">Crea tu cuenta</a>.</p>
    </div>
</div></section>
<?php require __DIR__ . '/footer.php'; ?>
</body></html>
