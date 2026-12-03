<?php
// Cerrar sesión o cambiar de cuenta desde el menú de usuario del header.
// Solo por POST y con token CSRF: un enlace o una imagen de otra web no puede sacarte de tu cuenta.
require_once __DIR__ . '/lib/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir(usuario_actual() ? 'mi-cuenta.php' : 'index.php');
}
exigir_csrf();
$cambiar = campo_post('cambiar') === '1';
logout();
// logout() destruye la sesión: se abre una nueva y limpia para dejar el aviso
iniciar_sesion();
// las dos acaban en el acceso, que es donde se ven los avisos
flash($cambiar ? 'info' : 'ok', $cambiar ? 'Has salido de tu cuenta. Entra con la otra.' : 'Has cerrado sesión. ¡Hasta pronto!');
redirigir('login.php');
