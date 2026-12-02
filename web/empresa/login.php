<?php
require_once __DIR__ . '/../lib/auth.php';
$cuenta = usuario_actual();
redirigir(($cuenta['rol'] ?? '') === 'empresa' ? 'panel.php' : '../login.php');
