<?php
require_once __DIR__ . '/lib/auth.php';
$bdCaida = !bd_disponible();   // sin base de datos no se puede entrar ni crear cuenta, pero la página carga

$volverPedido = is_string($_POST['volver'] ?? $_GET['volver'] ?? null) ? ($_POST['volver'] ?? $_GET['volver']) : '';
$volver = $volverPedido !== '' ? volver_seguro($volverPedido) : '';

if (usuario_actual()) {
    redirigir($volver !== '' && $volver !== 'index.php' ? $volver : 'mi-cuenta.php');
}
$errores = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$bdCaida) {
    exigir_csrf();
    // Una sola casilla para la edad (14+) y el consentimiento: las dos condiciones van escritas en su texto.
    $acepta = campo_post('acepto');
    $alta = registrar(campo_post('email'), campo_post('clave'), $acepta, null, $acepta === '1');
    if ($alta['ok']) {
        // se entra directamente: un paso menos (login() regenera el id de sesión)
        $acceso = login(campo_post('email'), campo_post('clave'));
        $cuentaNueva = $acceso['ok'] ? usuario_actual() : null;
        flash('ok', $cuentaNueva && $cuentaNueva['verificado']
            ? '¡Cuenta creada! Ya puedes votar.'
            : '¡Cuenta creada! La organización la revisa antes de abrirte el voto.');
        redirigir($acceso['ok'] ? ($volver !== '' && $volver !== 'index.php' ? $volver : 'mi-cuenta.php') : 'login.php');
    }
    $errores = $alta['errores'];
    // la edad y el consentimiento comparten casilla: un solo mensaje
    if (isset($errores['mayor14']) || isset($errores['privacidad'])) {
        unset($errores['mayor14'], $errores['privacidad']);
        $errores['acepto'] = 'Marca la casilla para seguir: hace falta tener 14 años o más y aceptar la privacidad.';
    }
}
$sufijo = $volver !== '' ? '?volver=' . rawurlencode($volver) : '';
$tituloPagina = 'Crear cuenta';
require __DIR__ . '/header.php';
?>
<section class="seccion acceso"><div class="container">
    <div class="acceso-tarjeta">
        <nav class="acceso-cambio" aria-label="Entrar o crear cuenta">
            <a href="login.php<?= h($sufijo) ?>">Entrar</a>
            <a href="registro.php<?= h($sufijo) ?>" aria-current="page">Crear cuenta</a>
        </nav>
        <h1 class="acceso-titulo">Crea tu cuenta</h1>
        <p class="acceso-sub">Solo correo y contraseña. Sirve para votar.</p>
        <?php if ($errores) { ?>
            <div class="acceso-error" role="alert" id="error-registro">
                <?php foreach ($errores as $error) { ?><p><?= h($error) ?></p><?php } ?>
            </div>
        <?php } ?>
        <?php if ($bdCaida) { ?>
        <p class="acceso-error" role="alert"><?= h(AVISO_SIN_BD) ?></p>
        <?php } else { ?>
        <form class="acceso-form" method="post">
            <?= csrf_campo() ?>
            <?php if ($volver !== '') { ?><input type="hidden" name="volver" value="<?= h($volver) ?>"><?php } ?>
            <label for="email">Correo</label>
            <input id="email" name="email" type="email" autocomplete="email" inputmode="email" required maxlength="254" value="<?= h(campo_post('email')) ?>"<?= isset($errores['email']) ? ' aria-invalid="true" aria-describedby="error-registro"' : '' ?>>
            <label for="clave">Contraseña</label>
            <div class="acceso-clave">
                <input id="clave" name="clave" type="password" autocomplete="new-password" required minlength="<?= CLAVE_MIN ?>" aria-describedby="ayuda-clave<?= isset($errores['clave']) ? ' error-registro' : '' ?>"<?= isset($errores['clave']) ? ' aria-invalid="true"' : '' ?>>
                <button type="button" class="acceso-ver" data-ver-clave="clave" aria-pressed="false" hidden>Ver</button>
            </div>
            <p class="acceso-ayuda" id="ayuda-clave">Mínimo <?= CLAVE_MIN ?> caracteres. Una frase corta vale.</p>
            <div class="acceso-casilla">
                <input id="acepto" type="checkbox" name="acepto" value="1" <?= campo_post('acepto') === '1' ? 'checked' : '' ?> required<?= isset($errores['acepto']) ? ' aria-invalid="true" aria-describedby="error-registro"' : '' ?>>
                <label for="acepto">Tengo 14 años o más y acepto la <a href="privacidad.php">política de privacidad</a>.</label>
            </div>
            <button type="submit" class="btn btn-acceso">Crear cuenta</button>
        </form>
        <?php } ?>
        <p class="acceso-pie">¿Ya tienes cuenta? <a href="login.php<?= h($sufijo) ?>">Entra</a></p>
    </div>
</div></section>
<?php require __DIR__ . '/footer.php'; ?>
</body></html>
