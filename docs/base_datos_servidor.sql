-- Esquema de la feria para importar en phpMyAdmin (versión 8). SIN datos personales: solo tablas, los 3 premios,
-- los ajustes iniciales (votación abierta y cuentas verificadas al registrarse) y los 20 centros de la red La Salle.
-- Cómo: en phpMyAdmin elige TU base de datos en la columna izquierda -> pestaña «Importar» -> este archivo -> Continuar.
-- Pensado para poder repetirse: usa CREATE TABLE IF NOT EXISTS e INSERT IGNORE y solo siembra los centros si no hay ninguno.
-- Es una copia de base_datos.sql sin las líneas CREATE DATABASE y USE (el servidor ya te da la base creada).
-- Si cambias base_datos.sql, vuelve a generar este archivo.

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

-- Versión 6: se vota a las empresas de web/empresas.txt (clave = nombre normalizado, ver empresa_clave() en lib/consultas.php).
CREATE TABLE IF NOT EXISTS votos_empresas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    empresa VARCHAR(80) NOT NULL,
    categoria VARCHAR(40) NOT NULL,
    creado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_voto_empresa_usuario_categoria (usuario_id, categoria),
    KEY idx_votos_empresas_categoria (categoria, empresa),
    CONSTRAINT fk_votos_empresas_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE CASCADE,
    CONSTRAINT fk_votos_empresas_categoria FOREIGN KEY (categoria) REFERENCES categorias_voto (clave)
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
    ('mejor-stand', 'Mejor stand', 'El puesto del mercadillo mejor presentado.'),
    ('innovador', 'Proyecto más innovador', 'La empresa simulada con la idea más original.'),
    ('publico', 'Favorito del público', 'La empresa que más te ha gustado en general.');
UPDATE categorias_voto SET descripcion = 'El puesto del mercadillo mejor presentado.' WHERE clave = 'mejor-stand';
UPDATE categorias_voto SET descripcion = 'La empresa que más te ha gustado en general.' WHERE clave = 'publico';
-- Versión 8: la votación nace abierta y las cuentas nuevas se verifican solas.
INSERT IGNORE INTO ajustes (clave, valor) VALUES
    ('votacion_abierta','1'), ('votacion_inicio',''), ('votacion_fin',''), ('registro_autoverifica','1');
-- En una base ya creada (versión anterior a la 8) se aplican una sola vez; una votación ya 'cerrada' no se reabre.
SET @migrar8 = NOT EXISTS (SELECT 1 FROM ajustes WHERE clave = 'esquema_version' AND CAST(valor AS UNSIGNED) >= 8);
UPDATE ajustes SET valor = '1' WHERE @migrar8 AND clave = 'votacion_abierta' AND valor <> 'cerrada';
UPDATE ajustes SET valor = '' WHERE @migrar8 AND clave IN ('votacion_inicio','votacion_fin');
UPDATE ajustes SET valor = '1' WHERE @migrar8 AND clave = 'registro_autoverifica';
UPDATE usuarios SET verificado = 1 WHERE @migrar8 AND rol = 'visitante';

-- Una instalación con catálogo conserva sus centros. Solo la primera instalación vacía recibe los 20 centros de la red La Salle.
SET @crear_centros = NOT EXISTS (SELECT 1 FROM centros)
    AND NOT EXISTS (SELECT 1 FROM ajustes WHERE clave = 'esquema_version' AND CAST(valor AS UNSIGNED) >= 2);
INSERT INTO centros (nombre, ciudad, descripcion, siglas, stand_color, web, imagen, ejemplo)
SELECT 'La Salle Buen Pastor', 'Jerez de la Frontera (Cádiz)', 'Centro de la red La Salle FP en Jerez de la Frontera. Ciclos como Servicios administrativos (FP Básica).', 'LSBP', '#1f5faf', 'https://centros.lasallefp.com/centros/la-salle-buen-pastor-cadiz/29', 'img/red-centros/29.webp', 0 FROM DUAL WHERE @crear_centros;
INSERT INTO centros (nombre, ciudad, descripcion, siglas, stand_color, web, imagen, ejemplo)
SELECT 'Colegio La Salle Santander', 'Santander (Cantabria)', 'Colegio de la red La Salle en Santander con Educación Infantil, Primaria, Secundaria y Bachillerato. Anfitrión de la feria.', 'LSST', '#08756d', 'https://lasallesantander.es/', 'img/centro-santander.jpg', 0 FROM DUAL WHERE @crear_centros;
INSERT INTO centros (nombre, ciudad, descripcion, siglas, stand_color, web, imagen, ejemplo)
SELECT 'La Salle Barceloneta', 'Barcelona', 'Centro de la red La Salle FP en Barcelona. Ciclos como Actividades comerciales (Grado medio) · Electromecánica de vehículos automóviles (Grado medio) · Gestión Administrativa (Grado medio).', 'LSBA', '#6c508c', 'https://centros.lasallefp.com/centros/la-salle-barceloneta-barcelona/23', 'img/red-centros/barceloneta-fachada.webp', 0 FROM DUAL WHERE @crear_centros;
INSERT INTO centros (nombre, ciudad, descripcion, siglas, stand_color, web, imagen, ejemplo)
SELECT 'Institución La Salle', 'Madrid', 'Centro de la red La Salle FP en Madrid. Ciclos como Administración de Sistemas Informáticos en Red (Grado superior) · Electromecánica de Vehículos Automóviles (Grado medio) · Gestión Administrativa (Grado medio).', 'ILS', '#aa4f35', 'https://centros.lasallefp.com/centros/institucion-la-salle-madrid/16', 'img/red-centros/16.webp', 0 FROM DUAL WHERE @crear_centros;
INSERT INTO centros (nombre, ciudad, descripcion, siglas, stand_color, web, imagen, ejemplo)
SELECT 'La Salle FMB Arcos de la Frontera', 'Arcos de la Frontera (Cádiz)', 'Centro de la red La Salle FP en Arcos de la Frontera. Ciclos como Administración y Finanzas (Grado superior) · Carrocería (Grado medio) · Gestión Administrativa (Grado medio).', 'LSAR', '#1f5faf', 'https://centros.lasallefp.com/centros/la-salle-fmb-arcos-de-la-frontera-cadiz/6', 'img/red-centros/6.webp', 0 FROM DUAL WHERE @crear_centros;
INSERT INTO centros (nombre, ciudad, descripcion, siglas, stand_color, web, imagen, ejemplo)
SELECT 'Colegio San Juan Bautista - La Salle (Los Corrales de Buelna)', 'Los Corrales de Buelna (Cantabria)', 'Centro de la red La Salle FP en Los Corrales de Buelna. Ciclos como Actividades comerciales (Grado medio) · Administración y Finanzas (Grado superior) · Automoción (Grado superior).', 'SJB', '#08756d', 'https://centros.lasallefp.com/centros/colegio-san-juan-bautista-la-salle-los-corrales-de-buelna-cantabria/1', 'img/red-centros/1.webp', 0 FROM DUAL WHERE @crear_centros;
INSERT INTO centros (nombre, ciudad, descripcion, siglas, stand_color, web, imagen, ejemplo)
SELECT 'La Salle Manlleu', 'Manlleu (Barcelona)', 'Centro de la red La Salle FP en Manlleu. Ciclos como Administración de Sistemas Informáticos en Red (Grado superior) · Administración y Finanzas (Grado superior) · Gestión Administrativa (Grado medio).', 'LSML', '#6c508c', 'https://centros.lasallefp.com/centros/la-salle-manlleu-barcelona/24', 'img/red-centros/24.webp', 0 FROM DUAL WHERE @crear_centros;
INSERT INTO centros (nombre, ciudad, descripcion, siglas, stand_color, web, imagen, ejemplo)
SELECT 'La Salle Griñón', 'Griñón (Madrid)', 'Centro de la red La Salle FP en Griñón. Ciclos como Sistemas Microinformáticos y Redes (Grado medio).', 'LSGR', '#aa4f35', 'https://centros.lasallefp.com/centros/la-salle-grinon-madrid/2', 'img/red-centros/2.webp', 0 FROM DUAL WHERE @crear_centros;
INSERT INTO centros (nombre, ciudad, descripcion, siglas, stand_color, web, imagen, ejemplo)
SELECT 'La Salle Viña', 'Cádiz', 'Centro de la red La Salle FP en Cádiz. Ciclos como Servicios administrativos (FP Básica).', 'LSVI', '#1f5faf', 'https://centros.lasallefp.com/centros/la-salle-vina-cadiz/28', 'img/red-centros/28.webp', 0 FROM DUAL WHERE @crear_centros;
INSERT INTO centros (nombre, ciudad, descripcion, siglas, stand_color, web, imagen, ejemplo)
SELECT 'Escuela Profesional La Salle Paterna', 'Paterna (Valencia)', 'Centro de la red La Salle FP en Paterna. Ciclos como Administración y Finanzas (Grado superior) · Electricidad y Electrónica (FP Básica) · Electromecánica de Vehículos Automóviles (Grado medio).', 'LSPA', '#08756d', 'https://centros.lasallefp.com/centros/escuela-profesional-la-salle-paterna/21', 'img/red-centros/21.webp', 0 FROM DUAL WHERE @crear_centros;
INSERT INTO centros (nombre, ciudad, descripcion, siglas, stand_color, web, imagen, ejemplo)
SELECT 'La Salle Santo Ángel', 'Zaragoza', 'Centro de la red La Salle en Zaragoza con Bachillerato y ciclos formativos de FP Básica, Grado Medio y Grado Superior, como Automatización y robótica industrial. Anfitrión de la feria.', 'LSSA', '#6c508c', 'https://lasallesantoangel.es/', 'img/centro-santo-angel.png', 0 FROM DUAL WHERE @crear_centros;
INSERT INTO centros (nombre, ciudad, descripcion, siglas, stand_color, web, imagen, ejemplo)
SELECT 'Irungo La Salle', 'Irun (Gipuzkoa)', 'Centro de la red La Salle FP en Irun. Ciclos como Administración y Finanzas (Grado superior) · Automatización y robótica industrial (Grado superior) · Mantenimiento electromecánico (Grado medio).', 'IRU', '#aa4f35', 'https://centros.lasallefp.com/centros/irungo-la-salle-guipuzcoa/9', 'img/red-centros/9.webp', 0 FROM DUAL WHERE @crear_centros;
INSERT INTO centros (nombre, ciudad, descripcion, siglas, stand_color, web, imagen, ejemplo)
SELECT 'La Salle Mollerussa', 'Mollerussa (Lleida)', 'Centro de la red La Salle FP en Mollerussa. Ciclos como Administración y Finanzas (Grado superior) · Automatización y robótica industrial (Grado superior) · Automoción (Grado superior).', 'LSMO', '#1f5faf', 'https://centros.lasallefp.com/centros/la-salle-mollerussa-lleida/12', 'img/red-centros/12.webp', 0 FROM DUAL WHERE @crear_centros;
INSERT INTO centros (nombre, ciudad, descripcion, siglas, stand_color, web, imagen, ejemplo)
SELECT 'La Salle Valladolid', 'Valladolid', 'Centro de la red La Salle FP en Valladolid. Ciclos como Gestión Administrativa (Grado medio) · Instalaciones eléctricas y automáticas (Grado medio) · Servicios administrativos (FP Básica).', 'LSVA', '#08756d', 'https://centros.lasallefp.com/centros/la-salle-valladolid/20', 'img/red-centros/20.webp', 0 FROM DUAL WHERE @crear_centros;
INSERT INTO centros (nombre, ciudad, descripcion, siglas, stand_color, web, imagen, ejemplo)
SELECT 'La Salle Girona', 'Girona', 'Centro de la red La Salle FP en Girona. Ciclos como Sistemas Microinformáticos y Redes (Grado medio).', 'LSGI', '#6c508c', 'https://centros.lasallefp.com/centros/la-salle-girona/15', 'img/red-centros/15.webp', 0 FROM DUAL WHERE @crear_centros;
INSERT INTO centros (nombre, ciudad, descripcion, siglas, stand_color, web, imagen, ejemplo)
SELECT 'La Salle Berrozpe', 'Andoain (Gipuzkoa)', 'Centro de la red La Salle FP en Andoain. Ciclos como Administración y Finanzas (Grado superior) · Electricidad y Electrónica (FP Básica) · Mantenimiento electromecánico (Grado medio).', 'BER', '#aa4f35', 'https://centros.lasallefp.com/centros/la-salle-berrozpe-guipuzcoa/10', 'img/red-centros/10.webp', 0 FROM DUAL WHERE @crear_centros;
INSERT INTO centros (nombre, ciudad, descripcion, siglas, stand_color, web, imagen, ejemplo)
SELECT 'La Salle Seu d''Urgell', 'La Seu d''Urgell (Lleida)', 'Centro de la red La Salle FP en La Seu d''Urgell. Ciclos como Administración y Finanzas (Grado superior) · Automoción (Grado superior) · Electromecánica de Vehículos Automóviles (Grado medio).', 'LSSU', '#1f5faf', 'https://centros.lasallefp.com/centros/la-salle-seu-d-urgell-lleida/13', 'img/red-centros/13.webp', 0 FROM DUAL WHERE @crear_centros;
INSERT INTO centros (nombre, ciudad, descripcion, siglas, stand_color, web, imagen, ejemplo)
SELECT 'La Salle La Estrella San Asensio', 'San Asensio (La Rioja)', 'Centro de la red La Salle FP en San Asensio. Ciclos como Actividades Agropecuarias (FP Básica) · Técnico en Producción Agropecuaria (Grado medio).', 'LSSE', '#08756d', 'https://centros.lasallefp.com/centros/la-salle-la-estrella-san-asensio-la-rioja/31', 'img/red-centros/31.webp', 0 FROM DUAL WHERE @crear_centros;
INSERT INTO centros (nombre, ciudad, descripcion, siglas, stand_color, web, imagen, ejemplo)
SELECT 'La Salle Palma', 'Palma (Illes Balears)', 'Centro de la red La Salle FP en Palma. Ciclos como Atención a personas en situación de dependencia (Grado medio) · Educación infantil (Grado superior) · Farmacia y Parafarmacia (Grado medio).', 'LSPM', '#6c508c', 'https://centros.lasallefp.com/centros/la-salle-palma-islas-baleares/26', 'img/red-centros/26.webp', 0 FROM DUAL WHERE @crear_centros;
INSERT INTO centros (nombre, ciudad, descripcion, siglas, stand_color, web, imagen, ejemplo)
SELECT 'La Salle Managua', 'Palencia', 'Centro de la red La Salle FP en Palencia. Ciclos como Cocina y restauración (FP Básica) · Fabricación y montaje (FP Básica) · Peluquería y estética (FP Básica).', 'LSMG', '#aa4f35', 'https://centros.lasallefp.com/centros/la-salle-managua-palencia/30', 'img/red-centros/30.webp', 0 FROM DUAL WHERE @crear_centros;
-- Versión 4 (bases antiguas): las plazas «Centro EJEMPLO NN» pasan a ser centros de la red La Salle.
-- Idempotente: una vez renombradas, la condición ya no coincide. Fuentes en docs/INVESTIGACION_CENTROS.md.
UPDATE centros SET nombre = 'La Salle Buen Pastor', ciudad = 'Jerez de la Frontera (Cádiz)', descripcion = 'Centro de la red La Salle FP en Jerez de la Frontera. Ciclos como Servicios administrativos (FP Básica).', siglas = 'LSBP', stand_color = '#1f5faf', web = 'https://centros.lasallefp.com/centros/la-salle-buen-pastor-cadiz/29', imagen = 'img/red-centros/29.webp'
    WHERE ejemplo = 1 AND siglas = 'E01' AND nombre LIKE 'Centro EJEMPLO %';
UPDATE centros SET nombre = 'Colegio La Salle Santander', ciudad = 'Santander (Cantabria)', descripcion = 'Colegio de la red La Salle en Santander con Educación Infantil, Primaria, Secundaria y Bachillerato. Anfitrión de la feria.', siglas = 'LSST', stand_color = '#08756d', web = 'https://lasallesantander.es/', imagen = 'img/centro-santander.jpg'
    WHERE ejemplo = 1 AND siglas = 'E02' AND nombre LIKE 'Centro EJEMPLO %';
UPDATE centros SET nombre = 'La Salle Barceloneta', ciudad = 'Barcelona', descripcion = 'Centro de la red La Salle FP en Barcelona. Ciclos como Actividades comerciales (Grado medio) · Electromecánica de vehículos automóviles (Grado medio) · Gestión Administrativa (Grado medio).', siglas = 'LSBA', stand_color = '#6c508c', web = 'https://centros.lasallefp.com/centros/la-salle-barceloneta-barcelona/23', imagen = 'img/red-centros/barceloneta-fachada.webp'
    WHERE ejemplo = 1 AND siglas = 'E03' AND nombre LIKE 'Centro EJEMPLO %';
UPDATE centros SET nombre = 'Institución La Salle', ciudad = 'Madrid', descripcion = 'Centro de la red La Salle FP en Madrid. Ciclos como Administración de Sistemas Informáticos en Red (Grado superior) · Electromecánica de Vehículos Automóviles (Grado medio) · Gestión Administrativa (Grado medio).', siglas = 'ILS', stand_color = '#aa4f35', web = 'https://centros.lasallefp.com/centros/institucion-la-salle-madrid/16', imagen = 'img/red-centros/16.webp'
    WHERE ejemplo = 1 AND siglas = 'E04' AND nombre LIKE 'Centro EJEMPLO %';
UPDATE centros SET nombre = 'La Salle FMB Arcos de la Frontera', ciudad = 'Arcos de la Frontera (Cádiz)', descripcion = 'Centro de la red La Salle FP en Arcos de la Frontera. Ciclos como Administración y Finanzas (Grado superior) · Carrocería (Grado medio) · Gestión Administrativa (Grado medio).', siglas = 'LSAR', stand_color = '#1f5faf', web = 'https://centros.lasallefp.com/centros/la-salle-fmb-arcos-de-la-frontera-cadiz/6', imagen = 'img/red-centros/6.webp'
    WHERE ejemplo = 1 AND siglas = 'E05' AND nombre LIKE 'Centro EJEMPLO %';
UPDATE centros SET nombre = 'Colegio San Juan Bautista - La Salle (Los Corrales de Buelna)', ciudad = 'Los Corrales de Buelna (Cantabria)', descripcion = 'Centro de la red La Salle FP en Los Corrales de Buelna. Ciclos como Actividades comerciales (Grado medio) · Administración y Finanzas (Grado superior) · Automoción (Grado superior).', siglas = 'SJB', stand_color = '#08756d', web = 'https://centros.lasallefp.com/centros/colegio-san-juan-bautista-la-salle-los-corrales-de-buelna-cantabria/1', imagen = 'img/red-centros/1.webp'
    WHERE ejemplo = 1 AND siglas = 'E06' AND nombre LIKE 'Centro EJEMPLO %';
UPDATE centros SET nombre = 'La Salle Manlleu', ciudad = 'Manlleu (Barcelona)', descripcion = 'Centro de la red La Salle FP en Manlleu. Ciclos como Administración de Sistemas Informáticos en Red (Grado superior) · Administración y Finanzas (Grado superior) · Gestión Administrativa (Grado medio).', siglas = 'LSML', stand_color = '#6c508c', web = 'https://centros.lasallefp.com/centros/la-salle-manlleu-barcelona/24', imagen = 'img/red-centros/24.webp'
    WHERE ejemplo = 1 AND siglas = 'E07' AND nombre LIKE 'Centro EJEMPLO %';
UPDATE centros SET nombre = 'La Salle Griñón', ciudad = 'Griñón (Madrid)', descripcion = 'Centro de la red La Salle FP en Griñón. Ciclos como Sistemas Microinformáticos y Redes (Grado medio).', siglas = 'LSGR', stand_color = '#aa4f35', web = 'https://centros.lasallefp.com/centros/la-salle-grinon-madrid/2', imagen = 'img/red-centros/2.webp'
    WHERE ejemplo = 1 AND siglas = 'E08' AND nombre LIKE 'Centro EJEMPLO %';
UPDATE centros SET nombre = 'La Salle Viña', ciudad = 'Cádiz', descripcion = 'Centro de la red La Salle FP en Cádiz. Ciclos como Servicios administrativos (FP Básica).', siglas = 'LSVI', stand_color = '#1f5faf', web = 'https://centros.lasallefp.com/centros/la-salle-vina-cadiz/28', imagen = 'img/red-centros/28.webp'
    WHERE ejemplo = 1 AND siglas = 'E09' AND nombre LIKE 'Centro EJEMPLO %';
UPDATE centros SET nombre = 'Escuela Profesional La Salle Paterna', ciudad = 'Paterna (Valencia)', descripcion = 'Centro de la red La Salle FP en Paterna. Ciclos como Administración y Finanzas (Grado superior) · Electricidad y Electrónica (FP Básica) · Electromecánica de Vehículos Automóviles (Grado medio).', siglas = 'LSPA', stand_color = '#08756d', web = 'https://centros.lasallefp.com/centros/escuela-profesional-la-salle-paterna/21', imagen = 'img/red-centros/21.webp'
    WHERE ejemplo = 1 AND siglas = 'E10' AND nombre LIKE 'Centro EJEMPLO %';
UPDATE centros SET nombre = 'La Salle Santo Ángel', ciudad = 'Zaragoza', descripcion = 'Centro de la red La Salle en Zaragoza con Bachillerato y ciclos formativos de FP Básica, Grado Medio y Grado Superior, como Automatización y robótica industrial. Anfitrión de la feria.', siglas = 'LSSA', stand_color = '#6c508c', web = 'https://lasallesantoangel.es/', imagen = 'img/centro-santo-angel.png'
    WHERE ejemplo = 1 AND siglas = 'E11' AND nombre LIKE 'Centro EJEMPLO %';
UPDATE centros SET nombre = 'Irungo La Salle', ciudad = 'Irun (Gipuzkoa)', descripcion = 'Centro de la red La Salle FP en Irun. Ciclos como Administración y Finanzas (Grado superior) · Automatización y robótica industrial (Grado superior) · Mantenimiento electromecánico (Grado medio).', siglas = 'IRU', stand_color = '#aa4f35', web = 'https://centros.lasallefp.com/centros/irungo-la-salle-guipuzcoa/9', imagen = 'img/red-centros/9.webp'
    WHERE ejemplo = 1 AND siglas = 'E12' AND nombre LIKE 'Centro EJEMPLO %';
UPDATE centros SET nombre = 'La Salle Mollerussa', ciudad = 'Mollerussa (Lleida)', descripcion = 'Centro de la red La Salle FP en Mollerussa. Ciclos como Administración y Finanzas (Grado superior) · Automatización y robótica industrial (Grado superior) · Automoción (Grado superior).', siglas = 'LSMO', stand_color = '#1f5faf', web = 'https://centros.lasallefp.com/centros/la-salle-mollerussa-lleida/12', imagen = 'img/red-centros/12.webp'
    WHERE ejemplo = 1 AND siglas = 'E13' AND nombre LIKE 'Centro EJEMPLO %';
UPDATE centros SET nombre = 'La Salle Valladolid', ciudad = 'Valladolid', descripcion = 'Centro de la red La Salle FP en Valladolid. Ciclos como Gestión Administrativa (Grado medio) · Instalaciones eléctricas y automáticas (Grado medio) · Servicios administrativos (FP Básica).', siglas = 'LSVA', stand_color = '#08756d', web = 'https://centros.lasallefp.com/centros/la-salle-valladolid/20', imagen = 'img/red-centros/20.webp'
    WHERE ejemplo = 1 AND siglas = 'E14' AND nombre LIKE 'Centro EJEMPLO %';
UPDATE centros SET nombre = 'La Salle Girona', ciudad = 'Girona', descripcion = 'Centro de la red La Salle FP en Girona. Ciclos como Sistemas Microinformáticos y Redes (Grado medio).', siglas = 'LSGI', stand_color = '#6c508c', web = 'https://centros.lasallefp.com/centros/la-salle-girona/15', imagen = 'img/red-centros/15.webp'
    WHERE ejemplo = 1 AND siglas = 'E15' AND nombre LIKE 'Centro EJEMPLO %';
UPDATE centros SET nombre = 'La Salle Berrozpe', ciudad = 'Andoain (Gipuzkoa)', descripcion = 'Centro de la red La Salle FP en Andoain. Ciclos como Administración y Finanzas (Grado superior) · Electricidad y Electrónica (FP Básica) · Mantenimiento electromecánico (Grado medio).', siglas = 'BER', stand_color = '#aa4f35', web = 'https://centros.lasallefp.com/centros/la-salle-berrozpe-guipuzcoa/10', imagen = 'img/red-centros/10.webp'
    WHERE ejemplo = 1 AND siglas = 'E16' AND nombre LIKE 'Centro EJEMPLO %';
UPDATE centros SET nombre = 'La Salle Seu d''Urgell', ciudad = 'La Seu d''Urgell (Lleida)', descripcion = 'Centro de la red La Salle FP en La Seu d''Urgell. Ciclos como Administración y Finanzas (Grado superior) · Automoción (Grado superior) · Electromecánica de Vehículos Automóviles (Grado medio).', siglas = 'LSSU', stand_color = '#1f5faf', web = 'https://centros.lasallefp.com/centros/la-salle-seu-d-urgell-lleida/13', imagen = 'img/red-centros/13.webp'
    WHERE ejemplo = 1 AND siglas = 'E17' AND nombre LIKE 'Centro EJEMPLO %';
UPDATE centros SET nombre = 'La Salle La Estrella San Asensio', ciudad = 'San Asensio (La Rioja)', descripcion = 'Centro de la red La Salle FP en San Asensio. Ciclos como Actividades Agropecuarias (FP Básica) · Técnico en Producción Agropecuaria (Grado medio).', siglas = 'LSSE', stand_color = '#08756d', web = 'https://centros.lasallefp.com/centros/la-salle-la-estrella-san-asensio-la-rioja/31', imagen = 'img/red-centros/31.webp'
    WHERE ejemplo = 1 AND siglas = 'E18' AND nombre LIKE 'Centro EJEMPLO %';
UPDATE centros SET nombre = 'La Salle Palma', ciudad = 'Palma (Illes Balears)', descripcion = 'Centro de la red La Salle FP en Palma. Ciclos como Atención a personas en situación de dependencia (Grado medio) · Educación infantil (Grado superior) · Farmacia y Parafarmacia (Grado medio).', siglas = 'LSPM', stand_color = '#6c508c', web = 'https://centros.lasallefp.com/centros/la-salle-palma-islas-baleares/26', imagen = 'img/red-centros/26.webp'
    WHERE ejemplo = 1 AND siglas = 'E19' AND nombre LIKE 'Centro EJEMPLO %';
UPDATE centros SET nombre = 'La Salle Managua', ciudad = 'Palencia', descripcion = 'Centro de la red La Salle FP en Palencia. Ciclos como Cocina y restauración (FP Básica) · Fabricación y montaje (FP Básica) · Peluquería y estética (FP Básica).', siglas = 'LSMG', stand_color = '#aa4f35', web = 'https://centros.lasallefp.com/centros/la-salle-managua-palencia/30', imagen = 'img/red-centros/30.webp'
    WHERE ejemplo = 1 AND siglas = 'E20' AND nombre LIKE 'Centro EJEMPLO %';
-- Versión 5: fuera los vídeos de muestra y la marca de ejemplo de los centros (idempotente).
DELETE FROM videos WHERE titulo LIKE 'EJEMPLO:%';
UPDATE centros SET ejemplo = 0 WHERE ejemplo = 1;
INSERT INTO ajustes (clave, valor) VALUES ('esquema_version','8')
ON DUPLICATE KEY UPDATE valor = GREATEST(CAST(valor AS UNSIGNED), 8);
COMMIT;
