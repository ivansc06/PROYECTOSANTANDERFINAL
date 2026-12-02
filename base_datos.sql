CREATE DATABASE IF NOT EXISTS proyecto_santander
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE proyecto_santander;

-- Desde aquí, el mismo esquema lo instala PDO en la base indicada por DB_DSN.
-- ESQUEMA DE LA FERIA
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(254) NOT NULL UNIQUE,
    hash_clave VARCHAR(255) NOT NULL,
    rol ENUM('visitante','empresa','admin') NOT NULL DEFAULT 'visitante',
    verificado TINYINT(1) NOT NULL DEFAULT 0,
    nombre VARCHAR(150) NULL,
    mayor14 TINYINT(1) NOT NULL DEFAULT 0,
    consentimiento_fecha DATETIME NULL,
    creado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- La versión inicial de usuarios no recogía la fecha del consentimiento.
SET @alter_usuario = IF(EXISTS(
    SELECT 1 FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'usuarios' AND column_name = 'consentimiento_fecha'
), 'SET @sin_cambio = 1', 'ALTER TABLE usuarios ADD COLUMN consentimiento_fecha DATETIME NULL');
PREPARE migracion FROM @alter_usuario;
EXECUTE migracion;
DEALLOCATE PREPARE migracion;

CREATE TABLE IF NOT EXISTS centros (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NULL UNIQUE,
    nombre VARCHAR(150) NOT NULL UNIQUE,
    ciudad VARCHAR(100) NULL,
    descripcion TEXT NULL,
    siglas VARCHAR(20) NULL,
    logo VARCHAR(255) NULL,
    stand_color VARCHAR(7) NULL,
    stand_modelo VARCHAR(40) NULL,
    enlace_meet VARCHAR(255) NULL,
    telefono VARCHAR(20) NULL,
    direccion VARCHAR(255) NULL,
    email_contacto VARCHAR(254) NULL,
    web VARCHAR(255) NULL,
    imagen VARCHAR(255) NULL,
    ejemplo TINYINT(1) NOT NULL DEFAULT 0,
    creado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_centros_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Adaptación de la tabla de David. Un único ALTER conserva PK, datos y referencias de reels e inscripciones.
-- Si en el histórico se repite un nombre, se conservan ambos centros y sus identificadores.
SET @alter_centro = IF(EXISTS(
    SELECT 1 FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'centros' AND column_name = 'id_centro'
), CONCAT('ALTER TABLE centros
    CHANGE COLUMN id_centro id INT NOT NULL AUTO_INCREMENT,
    CHANGE COLUMN url_oficial web VARCHAR(255) NULL,
    ADD COLUMN usuario_id INT NULL UNIQUE,
    ADD COLUMN logo VARCHAR(255) NULL,
    ADD COLUMN stand_color VARCHAR(7) NULL,
    ADD COLUMN stand_modelo VARCHAR(40) NULL,
    ADD COLUMN enlace_meet VARCHAR(255) NULL,
    ADD COLUMN telefono VARCHAR(20) NULL,
    ADD COLUMN direccion VARCHAR(255) NULL,
    ADD COLUMN email_contacto VARCHAR(254) NULL,
    ADD COLUMN ejemplo TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN creado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ADD CONSTRAINT fk_centros_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE SET NULL',
    IF(EXISTS(SELECT nombre FROM centros GROUP BY nombre HAVING COUNT(*) > 1),
       '', ', ADD UNIQUE KEY uq_centros_nombre (nombre)')), 'SET @sin_cambio = 1');
PREPARE migracion FROM @alter_centro;
EXECUTE migracion;
DEALLOCATE PREPARE migracion;

CREATE TABLE IF NOT EXISTS inscripciones (
    id_inscripcion INT AUTO_INCREMENT PRIMARY KEY,
    nombre_completo VARCHAR(150) NOT NULL,
    email VARCHAR(254) NOT NULL,
    fecha_inscripcion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    id_centro INT NOT NULL,
    CONSTRAINT fk_inscripciones_centros
        FOREIGN KEY (id_centro) REFERENCES centros (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS actividades (
    id_actividad INT AUTO_INCREMENT PRIMARY KEY,
    titulo VARCHAR(150) NOT NULL,
    fecha_hora_inicio DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS foros (
    id_foro INT AUTO_INCREMENT PRIMARY KEY,
    titulo VARCHAR(150) NOT NULL,
    tipo VARCHAR(50) NOT NULL,
    anio YEAR NOT NULL,
    descripcion TEXT NOT NULL,
    imagen VARCHAR(255)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS reels (
    id_reel INT AUTO_INCREMENT PRIMARY KEY,
    id_centro INT NOT NULL,
    titulo VARCHAR(150) NOT NULL,
    frase VARCHAR(255),
    video VARCHAR(255),
    imagen VARCHAR(255),
    CONSTRAINT fk_reels_centros
        FOREIGN KEY (id_centro) REFERENCES centros (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS videos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    centro_id INT NOT NULL,
    titulo VARCHAR(150) NOT NULL,
    ruta VARCHAR(255) NULL,
    enlace_externo VARCHAR(255) NULL,
    aprobado TINYINT(1) NOT NULL DEFAULT 0,
    creado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_videos_centro FOREIGN KEY (centro_id) REFERENCES centros (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS categorias_voto (
    clave VARCHAR(40) PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    descripcion VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS votos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    centro_id INT NOT NULL,
    categoria VARCHAR(40) NOT NULL,
    creado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_voto_usuario_categoria (usuario_id, categoria),
    KEY idx_votos_categoria (categoria, centro_id),
    CONSTRAINT fk_votos_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE CASCADE,
    CONSTRAINT fk_votos_centro FOREIGN KEY (centro_id) REFERENCES centros (id) ON DELETE CASCADE,
    CONSTRAINT fk_votos_categoria FOREIGN KEY (categoria) REFERENCES categorias_voto (clave)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS programa (
    id INT AUTO_INCREMENT PRIMARY KEY,
    dia DATE NOT NULL,
    hora CHAR(5) NOT NULL,
    hora_fin CHAR(5) NULL,
    bloque VARCHAR(100) NULL,
    titulo VARCHAR(150) NOT NULL,
    descripcion TEXT NULL,
    centro_id INT NULL,
    enlace_meet VARCHAR(255) NULL,
    enlace_externo VARCHAR(255) NULL,
    estado_confirmacion ENUM('provisional','confirmado') NOT NULL DEFAULT 'provisional',
    CONSTRAINT fk_programa_centro FOREIGN KEY (centro_id) REFERENCES centros (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ajustes (
    clave VARCHAR(60) PRIMARY KEY,
    valor VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS intentos_login (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ip VARCHAR(45) NOT NULL,
    email VARCHAR(254) NOT NULL,
    momento INT NOT NULL,
    KEY idx_intentos_email (email, momento),
    KEY idx_intentos_ip (ip, momento)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

START TRANSACTION;
INSERT IGNORE INTO categorias_voto (clave, nombre, descripcion) VALUES
    ('mejor-stand', 'Mejor stand', 'El stand virtual mejor presentado.'),
    ('innovador', 'Proyecto más innovador', 'La empresa simulada con la idea más original.'),
    ('publico', 'Favorito del público', 'El centro que más te ha gustado en general.');
INSERT IGNORE INTO ajustes (clave, valor) VALUES
    ('votacion_abierta','0'), ('votacion_inicio',''), ('votacion_fin',''), ('registro_autoverifica','0');
UPDATE ajustes SET valor = '0' WHERE clave = 'registro_autoverifica';

-- Una instalación con catálogo conserva sus centros. Solo la primera instalación vacía recibe la demo.
SET @crear_ejemplos = NOT EXISTS (SELECT 1 FROM centros)
    AND NOT EXISTS (SELECT 1 FROM ajustes WHERE clave = 'esquema_version' AND CAST(valor AS UNSIGNED) >= 2);
INSERT INTO centros (nombre, descripcion, siglas, stand_color, ejemplo)
SELECT CONCAT('Centro EJEMPLO ', LPAD(numero, 2, '0')), 'PENDIENTE de confirmación por la organización.',
       CONCAT('E', LPAD(numero, 2, '0')), ELT(1 + MOD(numero-1,4),'#1f5faf','#08756d','#6c508c','#aa4f35'), 1
FROM (
    SELECT 1 AS numero
    UNION ALL SELECT 2
    UNION ALL SELECT 3
    UNION ALL SELECT 4
    UNION ALL SELECT 5
    UNION ALL SELECT 6
    UNION ALL SELECT 7
    UNION ALL SELECT 8
    UNION ALL SELECT 9
    UNION ALL SELECT 10
    UNION ALL SELECT 11
    UNION ALL SELECT 12
    UNION ALL SELECT 13
    UNION ALL SELECT 14
    UNION ALL SELECT 15
    UNION ALL SELECT 16
    UNION ALL SELECT 17
    UNION ALL SELECT 18
    UNION ALL SELECT 19
    UNION ALL SELECT 20
) AS plazas
WHERE @crear_ejemplos;
-- Versión 3: un vídeo de muestra aprobado por cada centro de ejemplo que aún no tenga vídeos (idempotente).
INSERT INTO videos (centro_id, titulo, aprobado)
SELECT c.id, 'EJEMPLO: vídeo de presentación del stand', 1 FROM centros c
WHERE c.ejemplo = 1 AND NOT EXISTS (SELECT 1 FROM videos v WHERE v.centro_id = c.id);
INSERT INTO ajustes (clave, valor) VALUES ('esquema_version','3')
ON DUPLICATE KEY UPDATE valor = GREATEST(CAST(valor AS UNSIGNED), 3);
COMMIT;
