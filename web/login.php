<?php
require_once __DIR__ . '/lib/auth.php';
$bdCaida = !bd_disponible();   // sin base de datos no se puede entrar ni crear cuenta, pero la página carga

// a dónde volver después de entrar (solo páginas de esta carpeta, ver volver_seguro)
$volverPedido = is_string($_POST['volver'] ?? $_GET['volver'] ?? null) ? ($_POST['volver'] ?? $_GET['volver']) : '';
$volver = $volverPedido !== '' ? volver_seguro($volverPedido) : '';
$destino = fn(array $u) => ($volver !== '' && $volver !== 'index.php' && $u['rol'] === 'visitante') ? $volver : pagina_de_rol($u['rol']);

$cuenta = usuario_actual();
if ($cuenta) {
    redirigir($destino($cuenta));
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$bdCaida) {
    exigir_csrf();
    $acceso = login(campo_post('email'), campo_post('clave'));
    if ($acceso['ok']) {
        redirigir($destino($acceso['usuario']));
    }
    $error = $acceso['error'];
}
$sufijo = $volver !== '' ? '?volver=' . rawurlencode($volver) : '';
$tituloPagina = 'Entrar';
require __DIR__ . '/header.php';
?>
<section class="seccion acceso"><div class="container">
    <div class="acceso-tarjeta">
        <nav class="acceso-cambio" aria-label="Entrar o crear cuenta">
            <a href="login.php<?= h($sufijo) ?>" aria-current="page">Entrar</a>
            <a href="registro.php<?= h($sufijo) ?>">Crear cuenta</a>
        </nav>
        <h1 class="acceso-titulo">Hola de nuevo</h1>
        <p class="acceso-sub">Entra para votar y seguir la feria.</p>
        <?php flash_mostrar(); ?>
        <?php if ($error) { ?><p class="acceso-error" role="alert" id="error-acceso"><?= h($error === MSG_LOGIN_MAL ? 'El correo o la contraseña no coinciden. Revísalos y prueba otra vez.' : $error) ?></p><?php } ?>
        <?php if ($bdCaida) { ?>
        <p class="acceso-error" role="alert"><?= h(AVISO_SIN_BD) ?></p>
        <?php } else { ?>
        <form method="post" class="acceso-form">
            <?= csrf_campo() ?>
            <?php if ($volver !== '') { ?><input type="hidden" name="volver" value="<?= h($volver) ?>"><?php } ?>
            <label for="email">Correo</label>
            <input id="email" name="email" type="email" autocomplete="username" inputmode="email" maxlength="254" required value="<?= h(campo_post('email')) ?>"<?= $error ? ' aria-invalid="true" aria-describedby="error-acceso"' : ' autofocus' ?>>
            <label for="clave">Contraseña</label>
            <div class="acceso-clave">
                <input id="clave" name="clave" type="password" autocomplete="current-password" required<?= $error ? ' aria-invalid="true" aria-describedby="error-acceso" autofocus' : '' ?>>
                <button type="button" class="acceso-ver" data-ver-clave="clave" aria-pressed="false" hidden>Ver</button>
            </div>
            <button type="submit" class="btn btn-acceso">Entrar</button>
        </form>
        <?php } ?>
        <p class="acceso-pie">¿Primera vez? <a href="registro.php<?= h($sufijo) ?>">Crea tu cuenta</a></p>
    </div>
</div></section>
<?php require __DIR__ . '/footer.php'; ?>
</body></html>
