CREATE DATABASE IF NOT EXISTS proyecto_santander
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE proyecto_santander;

CREATE TABLE IF NOT EXISTS centros (
    id_centro INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(150) NOT NULL,
    ciudad VARCHAR(100),
    descripcion TEXT,
    siglas VARCHAR(20),
    url_oficial VARCHAR(255),
    imagen VARCHAR(255)
);

CREATE TABLE IF NOT EXISTS inscripciones (
    id_inscripcion INT AUTO_INCREMENT PRIMARY KEY,
    nombre_completo VARCHAR(150) NOT NULL,
    email VARCHAR(254) NOT NULL,
    fecha_inscripcion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    id_centro INT NOT NULL,
    CONSTRAINT fk_inscripciones_centros
        FOREIGN KEY (id_centro) REFERENCES centros (id_centro)
);

CREATE TABLE IF NOT EXISTS actividades (
    id_actividad INT AUTO_INCREMENT PRIMARY KEY,
    titulo VARCHAR(150) NOT NULL,
    fecha_hora_inicio DATETIME NOT NULL
);

CREATE TABLE IF NOT EXISTS foros (
    id_foro INT AUTO_INCREMENT PRIMARY KEY,
    titulo VARCHAR(150) NOT NULL,
    tipo VARCHAR(50) NOT NULL,
    anio YEAR NOT NULL,
    descripcion TEXT NOT NULL,
    imagen VARCHAR(255)
);

CREATE TABLE IF NOT EXISTS reels (
    id_reel INT AUTO_INCREMENT PRIMARY KEY,
    id_centro INT NOT NULL,
    titulo VARCHAR(150) NOT NULL,
    frase VARCHAR(255),
    video VARCHAR(255),
    imagen VARCHAR(255),
    CONSTRAINT fk_reels_centros
        FOREIGN KEY (id_centro) REFERENCES centros (id_centro)
);
