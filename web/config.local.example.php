<?php
// PLANTILLA. Copia este archivo como config.local.php (ese NO se sube a git) y rellénalo solo en el servidor.
// Si no existe config.local.php, la web usa SQLite en datos/feria.sqlite y no hace falta nada más.

// --- Opción A: SQLite en otra ruta (por ejemplo, fuera de la carpeta pública del servidor)
// defined("DB_RUTA") || define("DB_RUTA", "/ruta/privada/feria.sqlite");

// --- Opción B: MySQL (solo si el servidor del centro lo tiene)
// Crea antes la base de datos y un usuario con permisos solo sobre ella.
// Las tablas se crean solas la primera vez (bloque MySQL de web/lib/esquema.php).
// defined("DB_DSN")     || define("DB_DSN", "mysql:host=127.0.0.1;port=3306;dbname=proyecto_santander;charset=utf8mb4");
// defined("DB_USUARIO") || define("DB_USUARIO", "usuario_de_la_feria");
// defined("DB_CLAVE")   || define("DB_CLAVE", "pon_aqui_la_clave_solo_en_el_servidor");
