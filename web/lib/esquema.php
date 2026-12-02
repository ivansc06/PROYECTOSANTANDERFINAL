<?php
// Esquema de la base de datos de la feria.
// SQLite se instala aquí. MySQL utiliza el mismo base_datos.sql que se importa desde el cliente SQL.

const ESQUEMA_VERSION = 3;

// Las tres categorías de voto (clave => [nombre, descripción])
const CATEGORIAS_VOTO = [
    "mejor-stand" => ["Mejor stand", "El stand virtual mejor presentado."],
    "innovador"   => ["Proyecto más innovador", "La empresa simulada con la idea más original."],
    "publico"     => ["Favorito del público", "El centro que más te ha gustado en general."],
];

// Ajustes iniciales (solo se crean si no existen)
const AJUSTES_INICIALES = [
    "votacion_abierta"     => "0",
    "votacion_inicio"      => "",   // "AAAA-MM-DD HH:MM:SS" hora de Madrid; vacío = sin límite
    "votacion_fin"         => "",
    "registro_autoverifica" => "0",
];

function esquema_sqlite(): array
{
    return [
        "CREATE TABLE IF NOT EXISTS usuarios (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            email TEXT NOT NULL UNIQUE,
            hash_clave TEXT NOT NULL,
            rol TEXT NOT NULL DEFAULT 'visitante' CHECK (rol IN ('visitante','empresa','admin')),
            verificado INTEGER NOT NULL DEFAULT 0,
            nombre TEXT,
            mayor14 INTEGER NOT NULL DEFAULT 0,
            consentimiento_fecha TEXT,
            creado TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        )",
        "CREATE TABLE IF NOT EXISTS centros (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            usuario_id INTEGER UNIQUE REFERENCES usuarios(id) ON DELETE SET NULL,
            nombre TEXT NOT NULL UNIQUE,
            ciudad TEXT,
            descripcion TEXT,
            siglas TEXT,
            logo TEXT,
            stand_color TEXT,
            stand_modelo TEXT,
            enlace_meet TEXT,
            telefono TEXT,
            direccion TEXT,
            email_contacto TEXT,
            web TEXT,
            imagen TEXT,
            ejemplo INTEGER NOT NULL DEFAULT 0,
            creado TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        )",
        "CREATE TABLE IF NOT EXISTS videos (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            centro_id INTEGER NOT NULL REFERENCES centros(id) ON DELETE CASCADE,
            titulo TEXT NOT NULL,
            ruta TEXT,
            enlace_externo TEXT,
            aprobado INTEGER NOT NULL DEFAULT 0,
            creado TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        )",
        "CREATE TABLE IF NOT EXISTS categorias_voto (
            clave TEXT PRIMARY KEY,
            nombre TEXT NOT NULL,
            descripcion TEXT
        )",
        "CREATE TABLE IF NOT EXISTS votos (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            usuario_id INTEGER NOT NULL REFERENCES usuarios(id) ON DELETE CASCADE,
            centro_id INTEGER NOT NULL REFERENCES centros(id) ON DELETE CASCADE,
            categoria TEXT NOT NULL REFERENCES categorias_voto(clave),
            creado TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE (usuario_id, categoria)
        )",
        "CREATE TABLE IF NOT EXISTS programa (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            dia TEXT NOT NULL,
            hora TEXT NOT NULL,
            hora_fin TEXT,
            bloque TEXT,
            titulo TEXT NOT NULL,
            descripcion TEXT,
            centro_id INTEGER REFERENCES centros(id) ON DELETE SET NULL,
            enlace_meet TEXT,
            enlace_externo TEXT,
            estado_confirmacion TEXT NOT NULL DEFAULT 'provisional' CHECK (estado_confirmacion IN ('provisional','confirmado'))
        )",
        "CREATE TABLE IF NOT EXISTS ajustes (
            clave TEXT PRIMARY KEY,
            valor TEXT
        )",
        "CREATE TABLE IF NOT EXISTS intentos_login (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            ip TEXT NOT NULL,
            email TEXT NOT NULL,
            momento INTEGER NOT NULL
        )",
        "CREATE INDEX IF NOT EXISTS idx_intentos_email ON intentos_login (email, momento)",
        "CREATE INDEX IF NOT EXISTS idx_intentos_ip ON intentos_login (ip, momento)",
        "CREATE INDEX IF NOT EXISTS idx_votos_categoria ON votos (categoria, centro_id)",
    ];
}

function version_instalada(PDO $pdo): int
{
    try {
        return (int) $pdo->query("SELECT valor FROM ajustes WHERE clave = 'esquema_version'")->fetchColumn();
    } catch (PDOException $e) {
        $sinTabla = $e->getCode() === "42S02"
            || ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === "sqlite" && strpos($e->getMessage(), "no such table: ajustes") !== false);
        if (!$sinTabla) {
            throw $e;
        }
        return 0;
    }
}

function migrar_sqlite(PDO $pdo): void
{
    // IMMEDIATE serializa los primeros accesos a una base recién creada.
    $pdo->exec("BEGIN IMMEDIATE");
    try {
        if (version_instalada($pdo) < ESQUEMA_VERSION) {
            foreach (esquema_sqlite() as $sql) {
                $pdo->exec($sql);
            }
            $columnas = $pdo->query("PRAGMA table_info(usuarios)")->fetchAll(PDO::FETCH_ASSOC);
            if (!in_array("consentimiento_fecha", array_column($columnas, "name"), true)) {
                $pdo->exec("ALTER TABLE usuarios ADD COLUMN consentimiento_fecha TEXT");
            }
            $st = $pdo->prepare("INSERT OR IGNORE INTO categorias_voto (clave, nombre, descripcion) VALUES (?, ?, ?)");
            foreach (CATEGORIAS_VOTO as $clave => [$nombre, $descripcion]) {
                $st->execute([$clave, $nombre, $descripcion]);
            }
            $st = $pdo->prepare("INSERT OR IGNORE INTO ajustes (clave, valor) VALUES (?, ?)");
            foreach (AJUSTES_INICIALES as $clave => $valor) {
                $st->execute([$clave, $valor]);
            }
            $pdo->exec("UPDATE ajustes SET valor = '0' WHERE clave = 'registro_autoverifica'");
            if (!$pdo->query("SELECT 1 FROM centros LIMIT 1")->fetchColumn()) {
                $colores = ["#1f5faf", "#08756d", "#6c508c", "#aa4f35"];
                $st = $pdo->prepare("INSERT INTO centros (nombre, descripcion, siglas, stand_color, ejemplo) VALUES (?, ?, ?, ?, 1)");
                for ($i = 1; $i <= 20; $i++) {
                    $numero = sprintf("%02d", $i);
                    $st->execute(["Centro EJEMPLO $numero", "PENDIENTE de confirmación por la organización.", "E$numero", $colores[($i - 1) % 4]]);
                }
            }
            // Versión 3: cada centro de ejemplo recibe un vídeo de muestra aprobado (el póster y el reel salen de video_ejemplo()).
            $pdo->exec("INSERT INTO videos (centro_id, titulo, aprobado)
                SELECT id, 'EJEMPLO: vídeo de presentación del stand', 1 FROM centros
                WHERE ejemplo = 1 AND NOT EXISTS (SELECT 1 FROM videos WHERE videos.centro_id = centros.id)");
            $pdo->prepare("INSERT OR REPLACE INTO ajustes (clave, valor) VALUES ('esquema_version', ?)")->execute([(string) ESQUEMA_VERSION]);
        }
        $pdo->exec("COMMIT");
    } catch (Throwable $e) {
        $pdo->exec("ROLLBACK");
        throw $e;
    }
}

function migrar(PDO $pdo): void
{
    if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === "sqlite") {
        migrar_sqlite($pdo);
        return;
    }
    // El DDL de MySQL hace commits implícitos. Se toma un bloqueo con nombre para
    // impedir que dos peticiones intenten cambiar simultáneamente la tabla antigua.
    $bloqueo = "CONCAT('feria-esquema-', MD5(DATABASE()))";
    if ((int) $pdo->query("SELECT GET_LOCK($bloqueo, 15)")->fetchColumn() !== 1) {
        throw new RuntimeException("La base de datos está actualizándose. Inténtalo de nuevo.");
    }
    try {
        if (version_instalada($pdo) >= ESQUEMA_VERSION) {
            return;
        }
        $archivo = RAIZ_REPO . "/base_datos.sql";
        $texto = is_readable($archivo) ? file_get_contents($archivo) : "";
        $partes = explode("-- ESQUEMA DE LA FERIA", $texto, 2);
        if (count($partes) !== 2) {
            throw new RuntimeException("Para inicializar MySQL, instala base_datos.sql junto a web/ o impórtalo con tu cliente SQL.");
        }
        // El fichero usa SQL simple, una sentencia terminada en punto y coma por línea final.
        $sql = preg_replace('/^--[^\r\n]*/m', '', $partes[1]);
        foreach (preg_split('/;[ \t]*(?:\r?\n|$)/', $sql) as $sentencia) {
            if (trim($sentencia) !== "") {
                $pdo->exec($sentencia);
            }
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    } finally {
        $pdo->query("SELECT RELEASE_LOCK($bloqueo)")->closeCursor();
    }
}
