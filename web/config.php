<?php
// Datos de la feria: textos, programa, foros, concursos y creadores.
date_default_timezone_set("Europe/Madrid");

define("TITULO", "III FERIA VIRTUAL LA SALLE BUSINESS MATCH 2027");
define("SUBTITULO", "3 de febrero de 2027 — Encuentro de Empresas Simuladas");
define("LEMA", "Encuentro virtual en el que los alumnos de los centros La Salle presentan sus empresas simuladas.");
// Fecha según la solicitud de la organización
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

// Programa del día de la feria: miércoles 3 de febrero de 2027, horario peninsular.
define("FECHA_FERIA", "2027-02-03");
$enlaceProgramaOficial = ""; // URL del programa publicado por la organización; vacío = no se muestra el botón.
$programaDia = "Miércoles 3 de febrero de 2027. Horario peninsular.";
// "sala" es el espacio de la feria donde se celebra el acto; "enlace" (opcional) es la URL de Meet o Teams.
// Los seis hitos de la página 3 del encargo (traducción de Iván) mantienen su hora de inicio.
$programa = array(
    array("id" => 1, "hora" => "10:00", "fin" => "10:45", "bloque" => "Inauguración", "titulo" => "Bienvenida y conferencia inaugural", "sala" => "Sala principal",
        "descripcion" => "La Dirección de La Salle Santo Ángel y de La Salle Santander abre la III Feria Virtual Business Match y presenta cómo trabajan las empresas simuladas de la red La Salle."),
    array("id" => 2, "hora" => "10:45", "fin" => "11:15", "bloque" => "Concursos", "titulo" => "Presentación de los concursos", "sala" => "Sala de concursos",
        "descripcion" => "Se explican las cuatro categorías de vídeo de la feria, sus hashtags y cómo se evalúa cada una."),
    array("id" => 3, "hora" => "11:15", "fin" => "12:15", "bloque" => "Mesa redonda", "titulo" => "Mesa redonda: innovación", "sala" => "Sala principal",
        "descripcion" => "Profesorado de ciclos formativos y alumnado de empresas simuladas debaten cómo se innova en un proyecto de empresa desde el aula."),
    array("id" => 4, "hora" => "12:15", "fin" => "13:00", "bloque" => "Conferencia", "titulo" => "Conferencia central: emprender desde el aula", "sala" => "Sala principal",
        "descripcion" => "El profesorado coordinador de las empresas simuladas cuenta cómo se crea, se gestiona y se hace crecer una empresa simulada durante el curso."),
    array("id" => 5, "hora" => "13:00", "fin" => "13:45", "bloque" => "Demostración", "titulo" => "Demostración de proyectos", "sala" => "Sala de empresas",
        "descripcion" => "El alumnado de ciclos formativos enseña en directo los productos y servicios de sus empresas simuladas."),
    array("id" => 6, "hora" => "13:45", "fin" => "14:30", "bloque" => "Concursos", "titulo" => "Ronda de pitch de las empresas", "sala" => "Sala de concursos",
        "descripcion" => "Cada empresa simulada defiende su propuesta en un pitch comercial breve ante el resto de centros."),
    array("id" => 7, "hora" => "14:30", "fin" => "15:15", "bloque" => "Networking", "titulo" => "Sesión de networking", "sala" => "Rincón de networking",
        "descripcion" => "Encuentros en grupos pequeños entre compradores y vendedores de distintos centros para cerrar contactos y acuerdos simulados."),
    array("id" => 8, "hora" => "15:15", "fin" => "16:00", "bloque" => "Networking", "titulo" => "Visita a los stands", "sala" => "Sala de empresas",
        "descripcion" => "Recorrido libre por el directorio de empresas simuladas para conocer sus stands y hablar con sus equipos."),
    array("id" => 9, "hora" => "16:00", "fin" => "17:30", "bloque" => "Taller", "titulo" => "Taller de habilidades", "sala" => "Sala de empresas",
        "descripcion" => "Taller práctico de comunicación y negociación comercial para preparar la venta de una empresa simulada."),
    array("id" => 10, "hora" => "17:30", "fin" => "18:30", "bloque" => "Clausura y premios", "titulo" => "Clausura y entrega de premios", "sala" => "Sala principal",
        "descripcion" => "Se cierra la jornada y se entregan los premios de las cuatro categorías de concurso: viralidad para el pitch y jurado para las demás.")
);

// Foros de otros años: solo la edición anterior (La Salle Business Match 2025), según el resumen publicado por La Salle Los Corrales.
$foros = array(
    array("tipo" => "Feria virtual", "anio" => 2025, "titulo" => "Más de 40 empresas simuladas", "texto" => "Empresas de centros La Salle de toda España presentaron sus proyectos en una feria virtual.", "imagen" => ""),
    array("tipo" => "Networking", "anio" => 2025, "titulo" => "Compradores y vendedores", "texto" => "Stands en una plataforma virtual y reuniones por videoconferencia entre los equipos de las empresas.", "imagen" => ""),
    array("tipo" => "Concurso", "anio" => 2025, "titulo" => "Concurso de spots publicitarios", "texto" => "Las empresas simuladas compitieron con anuncios en vídeo de sus productos y servicios.", "imagen" => "")
);

// Concursos: 4 categorías según la solicitud de la organización
$categorias = array(
    "pitch" => array("nombre" => "Pitch Comercial", "hashtag" => "#PitchLSBM2026", "texto" => "Vídeo rápido para captar clientes.", "evalua" => "Premio a la viralidad, según me gusta y visitas."),
    "detras" => array("nombre" => "Detrás de las Cámaras", "hashtag" => "#BehindLSBM2026", "texto" => "Muestra el trabajo en equipo y los preparativos.", "evalua" => "Evaluado por un jurado."),
    "spot" => array("nombre" => "Spot Comercial", "hashtag" => "#SpotLSBM2026", "texto" => "Anuncio del producto o servicio estrella.", "evalua" => "Evaluado por un jurado."),
    "socio" => array("nombre" => "Recomienda a tu Socio", "hashtag" => "#SocioLSBM2026", "texto" => "Un colegio recomienda a una empresa de otro colegio.", "evalua" => "Evaluado por un jurado.")
);

// Los vídeos de concursos (máximo 30 s, vertical 9:16) van en videos/concursos/<clave>.mp4 o .webm; el póster en img/concursos/<clave>.jpg.

// Creadores (se muestran al final de la página de inicio).
// "avatar" es la hoja pixel art de img/avatar/; si está vacío salen las siglas.
$creadores = array(
    "Informáticos" => array(
        array("nombre" => "Diego", "siglas" => "D", "papel" => "Estructura, documentación y uso de la IA", "avatar" => "diego.png"),
        array("nombre" => "Iván", "siglas" => "I", "papel" => "PHP, funcionamiento y GitHub", "avatar" => "ivan.png"),
        array("nombre" => "David", "siglas" => "D", "papel" => "Base de datos, errores y soluciones", "avatar" => "david.png")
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
    "Acceso de centros" => "empresa/login.php",
    "Privacidad" => "privacidad.php"
);

// Cuenta oficial de la feria
$redes = array(
    "Instagram" => "https://www.instagram.com/FeriaLSBM",
    "TikTok" => "https://www.tiktok.com/@FeriaLSBM"
);
