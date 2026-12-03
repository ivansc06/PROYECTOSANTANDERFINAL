<?php
// Ejecutar desde una terminal de confianza: php herramientas/crear-admin.php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/../web/lib/auth.php';

fwrite(STDOUT, "Correo de la cuenta de administración: ");
$email = trim((string) fgets(STDIN));
$clave = bin2hex(random_bytes(18));
$resultado = crear_cuenta($email, $clave, 'admin', null, false, true);
if (!$resultado['ok']) {
    fwrite(STDERR, implode(PHP_EOL, $resultado['errores']) . PHP_EOL);
    exit(1);
}
fwrite(STDOUT, "Cuenta creada. Guarda esta contraseña en tu gestor de contraseñas: " . $clave . PHP_EOL);
