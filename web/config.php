<?php
// Datos de la feria. Rellena solo con información confirmada por la organización:
// el programa (horas y salas), los foros, los vídeos de concursos y las empresas son de ejemplo.
date_default_timezone_set("Europe/Madrid");

define("TITULO", "III FERIA VIRTUAL LA SALLE BUSINESS MATCH 2027");
define("SUBTITULO", "3 de febrero de 2027 — Encuentro de Empresas Simuladas");
define("LEMA", "Encuentro virtual en el que los alumnos de los centros La Salle presentan sus empresas simuladas.");
// Fecha según la solicitud de la organización (antes: 2027-03-18; el SQL de ejemplo usa 2027-03-15)
define("FECHA_INICIO", "2027-02-03 10:00:00");
// rutas absolutas para file_exists / file (no dependen del directorio de trabajo)
define("RUTA_WEB", __DIR__ . "/");
define("FICHERO_CENTROS", RUTA_WEB . "centros.txt");
define("FICHERO_EMPRESAS", RUTA_WEB . "empresas.txt");
define("FICHERO_INSCRIPCIONES", RUTA_WEB . "inscripciones.php");
define("CARPETA_IMG", "img/");
define("CARPETA_VIDEOS", "videos/");

// Menu: archivo de la pagina => texto
$menu = array(
    "index.php" => "Inicio",
    "programa.php" => "Programa",
    "empresas.php" => "Empresas",
    "concursos.php" => "Concursos",
    "centros.php" => "Centros",
    "votar.php" => "Votación"
);

// Programa del dia de la feria (PROVISIONAL: horas, salas y enlaces por confirmar)
define("FECHA_FERIA", "2027-02-03");
$enlaceProgramaOficial = ""; // PENDIENTE: URL del programa publicada por la organización.
$programaDia = "Miércoles 3 de febrero de 2027. Horario peninsular.";
// "sala" es el enlace de la videollamada (Google Meet o Teams); "#" = enlace por confirmar
// Adaptación provisional de los seis hitos de la página 3 del encargo.
$programa = array(
    array("id" => 1, "hora" => "10:00", "fin" => "11:15", "bloque" => "Apertura", "titulo" => "Bienvenida y conferencia inaugural", "sala" => "#"),
    array("id" => 2, "hora" => "11:15", "fin" => "13:00", "bloque" => "Debate", "titulo" => "Mesa redonda sobre tendencias de innovación", "sala" => "#"),
    array("id" => 3, "hora" => "13:00", "fin" => "14:30", "bloque" => "Demostración", "titulo" => "Muestra tecnológica en directo", "sala" => "#"),
    array("id" => 4, "hora" => "14:30", "fin" => "16:00", "bloque" => "Encuentro", "titulo" => "Sesión de contactos profesionales", "sala" => "#"),
    array("id" => 5, "hora" => "16:00", "fin" => "17:30", "bloque" => "Taller", "titulo" => "Taller de desarrollo de habilidades", "sala" => "#"),
    array("id" => 6, "hora" => "17:30", "fin" => "", "bloque" => "Clausura", "titulo" => "Ceremonia de clausura y entrega de premios", "sala" => "#")
);

// Foros de otros años (de ejemplo, sin confirmar)
$foros = array(
    array("tipo" => "Conferencia", "anio" => 2025, "titulo" => "Cómo captar al público", "texto" => "Una charla para abrir la feria con empresas y centros.", "imagen" => "ejemplo-foro-1.svg"),
    array("tipo" => "Mesa redonda", "anio" => 2025, "titulo" => "Hablan los expertos", "texto" => "Profesionales del sector responden a las preguntas del alumnado.", "imagen" => "ejemplo-foro-2.svg"),
    array("tipo" => "Presentación", "anio" => 2026, "titulo" => "Proyectos innovadores", "texto" => "Los centros muestran sus ideas más innovadoras.", "imagen" => "ejemplo-foro-3.svg"),
    array("tipo" => "Networking", "anio" => 2026, "titulo" => "Centros y empresas", "texto" => "Encuentros en grupos pequeños para crear contactos.", "imagen" => "ejemplo-foro-4.svg"),
    array("tipo" => "Taller", "anio" => 2026, "titulo" => "Aprender haciendo", "texto" => "Ejemplos reales de empresa para practicar.", "imagen" => "ejemplo-foro-5.svg"),
    array("tipo" => "Charla", "anio" => 2026, "titulo" => "Charla distendida", "texto" => "Una conversación relajada para cerrar la jornada.", "imagen" => "ejemplo-foro-6.svg")
);

// Concursos: 4 categorías según la solicitud de la organización
$categorias = array(
    "pitch" => array("nombre" => "Pitch Comercial", "hashtag" => "#PitchLSBM2026", "texto" => "Vídeo rápido para captar clientes.", "evalua" => "Premio a la viralidad, según me gusta y visitas."),
    "detras" => array("nombre" => "Detrás de las Cámaras", "hashtag" => "#BehindLSBM2026", "texto" => "Trabajo en equipo y preparativos de la feria.", "evalua" => "Evaluado por el Jurado."),
    "spot" => array("nombre" => "Spot Comercial", "hashtag" => "#SpotLSBM2026", "texto" => "Anuncio del producto o servicio estrella.", "evalua" => "Evaluado por el Jurado."),
    "socio" => array("nombre" => "Recomienda a tu Socio", "hashtag" => "#SocioLSBM2026", "texto" => "Un colegio recomienda a una empresa de otro colegio.", "evalua" => "Evaluado por el Jurado.")
);

// Vídeos de concursos (máximo 30 s, vertical 9:16). Archivos en videos/ y póster en img/.
// Si el vídeo no existe sale el póster con «Vídeo próximamente». Todos son de EJEMPLO.
$concursos = array(
    array("categoria" => "pitch", "titulo" => "Nuestro pitch en 30 segundos", "centro" => "Colegio La Salle Santander", "empresa" => "Tech Solutions", "video" => "reel-pitch.mp4", "poster" => "reel-pitch.jpg", "duracion" => 30, "ia" => true, "ejemplo" => true),
    array("categoria" => "detras", "titulo" => "Así preparamos el stand", "centro" => "La Salle Santo Ángel", "empresa" => "EcoFuture", "video" => "reel-detras.mp4", "poster" => "reel-detras.jpg", "duracion" => 30, "ia" => true, "ejemplo" => true),
    array("categoria" => "spot", "titulo" => "Spot de nuestro producto estrella", "centro" => "La Salle Manlleu", "empresa" => "Digital Marketing", "video" => "reel-spot.mp4", "poster" => "reel-spot.jpg", "duracion" => 30, "ia" => true, "ejemplo" => true),
    array("categoria" => "socio", "titulo" => "Os recomendamos a nuestro socio", "centro" => "La Salle Barceloneta", "empresa" => "Verde Urbano", "video" => "reel-socio.mp4", "poster" => "reel-socio.jpg", "duracion" => 30, "ia" => true, "ejemplo" => true)
);

// Creadores (se muestran al final de la página de inicio).
// "avatar" es la hoja pixel art de img/avatar/; si está vacío salen las siglas.
// Los nombres de Santander se ponen solo cuando den su permiso.
$creadores = array(
    "Informáticos" => array(
        array("nombre" => "Diego", "siglas" => "D", "papel" => "Estructura, documentación y uso de la IA", "avatar" => "diego.png"),
        array("nombre" => "Iván", "siglas" => "I", "papel" => "PHP, funcionamiento y GitHub", "avatar" => "ivan.png"),
        array("nombre" => "David", "siglas" => "D", "papel" => "Base de datos, errores y soluciones", "avatar" => "david.png")
    ),
    "Administrativos" => array(
        array("nombre" => "Por confirmar", "siglas" => "?", "papel" => "La Salle Santander", "avatar" => ""),
        array("nombre" => "Por confirmar", "siglas" => "?", "papel" => "La Salle Santander", "avatar" => ""),
        array("nombre" => "Por confirmar", "siglas" => "?", "papel" => "La Salle Santander", "avatar" => "")
    )
);

// Enlaces del pie (solo páginas reales)
$enlacesPie = array(
    "Programa" => "programa.php",
    "Empresas" => "empresas.php",
    "Concursos" => "concursos.php",
    "Colegios" => "centros.php",
    "Foros anteriores" => "foros.php",
    "Registro de visitantes" => "registro.php",
    "Expositores" => "empresa/login.php",
    "Privacidad" => "privacidad.php"
);

// Cuenta oficial de la feria
$redes = array(
    "Instagram" => "https://www.instagram.com/FeriaLSBM",
    "TikTok" => "https://www.tiktok.com/@FeriaLSBM"
);
