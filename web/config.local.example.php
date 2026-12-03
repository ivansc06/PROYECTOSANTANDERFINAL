<?php
// PLANTILLA. Copia este archivo como config.local.php (ese NO se sube a git) y rellénalo solo en el servidor.
// Es la ÚNICA configuración de base de datos: la lee lib/db.php (función db()). No hay otro formato.
// Sin config.local.php, en tu ordenador la web usa SQLite en datos/feria.sqlite y no hace falta nada más.

// --- SERVIDOR (MySQL): http://172.26.10.1:8088/ desde /var/www/Grupo8
// 1. En phpMyAdmin, con la base de datos del grupo ya elegida, importa docs/base_datos_servidor.sql una vez
//    (sin CREATE DATABASE ni USE; la base y el usuario ya los tienes). No se crea sola.
// 2. Rellena estas tres líneas. El host suele ser localhost o 127.0.0.1; el puerto, 3306.
defined("DB_DSN")     || define("DB_DSN", "mysql:host=127.0.0.1;port=3306;dbname=NOMBRE_DE_LA_BASE;charset=utf8mb4");
defined("DB_USUARIO") || define("DB_USUARIO", "USUARIO_DE_MYSQL");
defined("DB_CLAVE")   || define("DB_CLAVE", "CLAVE_DE_MYSQL");   // solo se escribe en el servidor, nunca en git ni en chats

// --- Opcional: carpeta para las subidas de las empresas (vídeos). Por defecto es la carpeta de arriba de la web
// (/var/www). Si el usuario de FTP/PHP no puede escribir ahí, crea una carpeta y ponla aquí. Debe ser escribible
// por PHP. Dentro de la web, el .htaccess que crea la propia web impide verla desde el navegador.
// defined("DIR_PRIVADO") || define("DIR_PRIVADO", "/var/www/Grupo8/privado");

// --- Alternativa en local: SQLite en otra ruta
// defined("DB_RUTA") || define("DB_RUTA", "C:/ruta/privada/feria.sqlite");
