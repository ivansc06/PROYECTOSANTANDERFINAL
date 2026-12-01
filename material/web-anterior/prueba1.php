<?php
// ===== DATOS DE LA WEB =====
date_default_timezone_set("Europe/Madrid");

$titulo = "III FERIA VIRTUAL LA SALLE BUSINESS MATCH 2027";
$fechaInicio = "2027-03-18 10:00:00"; // cambiar por la fecha real
$ficheroCentros = "centros.txt";
$ficheroInscripciones = "inscripciones.txt";

// Menú: clave = id de la sección, valor = texto
$menu = array(
    "inicio" => "Inicio",
    "centros" => "Centros",
    "programa" => "Programa",
    "foros" => "Foros",
    "reels" => "Reels"
);

// Programa del día 1
$programa = array(
    array("hora" => "10:00", "titulo" => "Bienvenida y conferencia inaugural"),
    array("hora" => "11:15", "titulo" => "Mesa redonda: innovación"),
    array("hora" => "13:00", "titulo" => "Demostración de proyectos"),
    array("hora" => "14:30", "titulo" => "Sesión de networking"),
    array("hora" => "16:00", "titulo" => "Taller de habilidades"),
    array("hora" => "17:30", "titulo" => "Clausura y premios")
);

// Foros de otros años
$foros = array(
    array("edicion" => "I Feria", "anio" => 2025, "titulo" => "Conferencia: captar al público", "texto" => "Una charla para abrir la feria con empresas y centros."),
    array("edicion" => "I Feria", "anio" => 2025, "titulo" => "Mesa redonda: hablan los expertos", "texto" => "Profesionales del sector responden a las preguntas del alumnado."),
    array("edicion" => "II Feria", "anio" => 2026, "titulo" => "Presentación de proyectos", "texto" => "Los centros muestran sus ideas más innovadoras."),
    array("edicion" => "II Feria", "anio" => 2026, "titulo" => "Networking entre centros y empresas", "texto" => "Encuentros en grupos pequeños para crear contactos."),
    array("edicion" => "II Feria", "anio" => 2026, "titulo" => "Taller práctico", "texto" => "Aprender haciendo, con ejemplos reales de empresa."),
    array("edicion" => "II Feria", "anio" => 2026, "titulo" => "Charla distendida", "texto" => "Una conversación relajada para cerrar la jornada.")
);

// Reels
$reels = array(
    array("titulo" => "Innovación", "centro" => "IES Labordeta"),
    array("titulo" => "Impacto global", "centro" => "Col·legi Montserrat"),
    array("titulo" => "Arte y creatividad", "centro" => "IES Miguel de Cervantes")
);

// ===== LEER LOS CENTROS DE centros.txt =====
// Cada línea: nombre|ciudad|info|siglas|enlace
$centros = array();
$ciudades = array();

if (file_exists($ficheroCentros)) {
    $lineas = file($ficheroCentros);
    sort($lineas);

    foreach ($lineas as $linea) {
        $linea = trim($linea);
        if ($linea != "") {
            $campos = explode("|", $linea);
            if (count($campos) == 5) {
                $centro = array(
                    "nombre" => $campos[0],
                    "ciudad" => $campos[1],
                    "info" => $campos[2],
                    "siglas" => $campos[3],
                    "url" => $campos[4]
                );
                $centros[] = $centro;

                // guardamos la ciudad si no estaba ya
                if (!in_array($campos[1], $ciudades)) {
                    $ciudades[] = $campos[1];
                }
            }
        }
    }
}

// ===== GUARDAR LA INSCRIPCIÓN EN inscripciones.txt =====
$mensaje = "";
$tipoMensaje = "";
$nombre = "";
$email = "";
$centroElegido = "";

if (isset($_POST["enviar"])) {
    $nombre = trim($_POST["nombre"]);
    $email = trim($_POST["email"]);
    $centroElegido = $_POST["centro"];

    // comprobamos si el centro elegido está en la lista
    $centroValido = false;
    foreach ($centros as $centro) {
        if ($centro["nombre"] == $centroElegido) {
            $centroValido = true;
        }
    }

    if ($nombre == "" || $email == "") {
        $mensaje = "Rellena el nombre y el correo electrónico.";
        $tipoMensaje = "danger";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $mensaje = "El correo electrónico no es válido.";
        $tipoMensaje = "danger";
    } elseif (!$centroValido) {
        $mensaje = "Elige un centro de la lista.";
        $tipoMensaje = "danger";
    } else {
        // quitamos el | para que no se rompa el formato del fichero
        $nombre = str_replace("|", " ", $nombre);

        $fichero = fopen($ficheroInscripciones, "a");
        if ($fichero) {
            fwrite($fichero, date("Y-m-d H:i") . "|" . $nombre . "|" . $email . "|" . $centroElegido . "\n");
            fclose($fichero);
            $mensaje = "¡Inscripción guardada! Nos vemos en la feria, " . htmlspecialchars($nombre) . ".";
            $tipoMensaje = "success";
            $nombre = "";
            $email = "";
            $centroElegido = "";
        } else {
            $mensaje = "No se pudo guardar la inscripción.";
            $tipoMensaje = "danger";
        }
    }
}

// contar las inscripciones
$totalInscritos = 0;
if (file_exists($ficheroInscripciones)) {
    $totalInscritos = count(file($ficheroInscripciones));
}

// ===== ESTADO DE LA FERIA =====
$timestampInicio = strtotime($fechaInicio);
$faltan = $timestampInicio - time();

if ($faltan <= 0) {
    $textoContador = "La feria ya ha comenzado";
} elseif ($faltan < 7 * 86400) {
    $textoContador = "¡Queda menos de una semana!";
} else {
    $textoContador = "Faltan para el inicio de la feria";
}
?>
<!DOCTYPE html>
<html lang="es">
    <head>
        <title><?php echo $titulo; ?></title>
        <meta charset="UTF-8">
        <meta name="keywords" content="feria virtual, La Salle, Business Match, centros, empresas">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700;800&display=swap" rel="stylesheet">
        <link href="../bootstrap-5.3.8-dist/css/bootstrap.min.css" rel="stylesheet">
        <link href="hola.css" rel="stylesheet" type="text/css">
    </head>
    <body>

      <!-- MENÚ (se genera con el array $menu) -->
      <nav class="navbar navbar-expand-lg navbar-feria sticky-top">
        <div class="container-fluid px-lg-5">
            <a class="navbar-brand" href="#inicio">La Salle Business Match</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#MenuNav" aria-controls="MenuNav" aria-expanded="false" aria-label="Abrir menú">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="MenuNav">
                <ul class="navbar-nav ms-auto align-items-lg-center">
                    <?php foreach ($menu as $id => $texto) { ?>
                    <li class="nav-item"><a class="nav-link" href="#<?php echo $id; ?>"><?php echo $texto; ?></a></li>
                    <?php } ?>
                    <li class="nav-item ms-lg-2"><a class="btn btn-feria btn-feria-amarillo" href="#inscripcion">Inscríbete</a></li>
                </ul>
            </div>
        </div>
      </nav>

      <!-- TÍTULO -->
      <header class="cabecera" id="inicio">
        <div class="container">
            <h1>III FERIA VIRTUAL LA SALLE<br>BUSINESS MATCH 2027</h1>
            <p>Conecta con los centros participantes, descubre sus proyectos y participa en los foros y encuentros de la feria.</p>
            <div class="mt-4 d-flex justify-content-center gap-3 flex-wrap">
                <a href="#centros" class="btn btn-feria btn-feria-amarillo">Ver centros</a>
                <a href="#programa" class="btn btn-feria">Ver programa</a>
            </div>
        </div>
      </header>

      <!-- CONTADOR -->
      <section class="contador-zona" id="contador">
        <div class="container">
            <h2><?php echo $textoContador; ?></h2>
            <div class="contador">
                <div class="contador-caja"><span class="contador-numero" id="dias">00</span><span class="contador-texto">Días</span></div>
                <div class="contador-caja"><span class="contador-numero" id="horas">00</span><span class="contador-texto">Horas</span></div>
                <div class="contador-caja"><span class="contador-numero" id="minutos">00</span><span class="contador-texto">Minutos</span></div>
                <div class="contador-caja"><span class="contador-numero" id="segundos">00</span><span class="contador-texto">Segundos</span></div>
            </div>
            <a href="#inscripcion" class="btn btn-feria btn-feria-amarillo">Inscríbete</a>
        </div>
      </section>

      <!-- CENTROS (leídos de centros.txt) -->
      <section class="seccion" id="centros">
        <div class="container">
            <h2 class="titulo-seccion">Centros participantes</h2>
            <p class="subtitulo-seccion">
                <?php echo count($centros); ?> centros de <?php echo count($ciudades); ?> ciudades
                (<?php echo implode(", ", $ciudades); ?>).
            </p>
            <?php if (count($centros) == 0) { ?>
                <p class="text-center">No se pudo leer <?php echo $ficheroCentros; ?>. Comprueba que está en la misma carpeta que prueba1.php.</p>
            <?php } else { ?>
            <div class="row g-4">
                <?php foreach ($centros as $centro) { ?>
                <div class="col-12 col-sm-6 col-lg-3">
                    <div class="tarjeta-centro">
                        <div class="centro-imagen"><?php echo $centro["siglas"]; ?></div>
                        <div class="card-body">
                            <h3><?php echo $centro["nombre"]; ?></h3>
                            <p class="centro-ciudad"><?php echo $centro["ciudad"]; ?></p>
                            <p class="centro-info"><?php echo $centro["info"]; ?></p>
                            <a href="<?php echo $centro["url"]; ?>" class="btn btn-feria btn-sm">Ver perfil</a>
                        </div>
                    </div>
                </div>
                <?php } ?>
            </div>
            <?php } ?>
        </div>
      </section>

      <!-- PROGRAMA (array $programa) -->
      <section class="seccion seccion-gris" id="programa">
        <div class="container">
            <h2 class="titulo-seccion">Programa de la feria</h2>
            <p class="subtitulo-seccion">Día 1. Todas las horas en horario peninsular.</p>
            <div class="programa-scroll">
                <div class="programa">
                    <?php for ($i = 0; $i < count($programa); $i++) { ?>
                    <div class="programa-paso">
                        <div class="programa-punto"><?php echo $i + 1; ?></div>
                        <span class="programa-hora"><?php echo $programa[$i]["hora"]; ?></span>
                        <span class="programa-titulo"><?php echo $programa[$i]["titulo"]; ?></span>
                    </div>
                    <?php } ?>
                </div>
            </div>
        </div>
      </section>

      <!-- FOROS DE OTROS AÑOS (array $foros) -->
      <section class="seccion" id="foros">
        <div class="container">
            <h2 class="titulo-seccion">Foros de otros años</h2>
            <p class="subtitulo-seccion">Un repaso a los mejores momentos de las ediciones anteriores.</p>
            <div class="row g-4">
                <?php foreach ($foros as $foro) { ?>
                <div class="col-12 col-sm-6 col-lg-4">
                    <div class="foro-tarjeta">
                        <div class="foro-imagen"><?php echo $foro["edicion"]; ?></div>
                        <div class="card-body">
                            <span class="foro-edicion"><?php echo $foro["anio"]; ?></span>
                            <h3><?php echo $foro["titulo"]; ?></h3>
                            <p><?php echo $foro["texto"]; ?></p>
                        </div>
                    </div>
                </div>
                <?php } ?>
            </div>
        </div>
      </section>

      <!-- REELS Y ENLACES A LOS CENTROS -->
      <section class="seccion seccion-gris" id="reels">
        <div class="container">
            <h2 class="titulo-seccion">Reels de los centros</h2>
            <p class="subtitulo-seccion">Vídeos cortos para conocer a los centros en menos de un minuto.</p>
            <div class="row g-4 justify-content-center">
                <?php foreach ($reels as $reel) { ?>
                <div class="col-10 col-sm-6 col-lg-3">
                    <div class="reel">
                        <button type="button" class="reel-play" aria-label="Reproducir reel">&#9654;</button>
                        <h3><?php echo $reel["titulo"]; ?></h3>
                        <p><?php echo $reel["centro"]; ?></p>
                    </div>
                </div>
                <?php } ?>
            </div>

            <h3 class="text-center mt-5 mb-4 fs-5">Accede directamente a cada centro</h3>
            <div class="row g-3">
                <?php foreach ($centros as $centro) { ?>
                <div class="col-6 col-lg-3"><a class="enlace-centro" href="<?php echo $centro["url"]; ?>"><?php echo $centro["nombre"]; ?></a></div>
                <?php } ?>
            </div>
        </div>
      </section>

      <!-- INSCRIPCIÓN (se guarda en inscripciones.txt) -->
      <section class="seccion" id="inscripcion">
        <div class="container">
            <h2 class="titulo-seccion">Inscríbete</h2>
            <p class="subtitulo-seccion">
                <?php if ($totalInscritos > 0) { ?>
                    Ya hay <?php echo $totalInscritos; ?> inscritos. ¡Reserva tu plaza!
                <?php } else { ?>
                    Sé la primera persona en inscribirte.
                <?php } ?>
            </p>
            <div class="row justify-content-center">
                <div class="col-12 col-md-8 col-lg-6">
                    <?php if ($mensaje != "") { ?>
                        <div class="alert alert-<?php echo $tipoMensaje; ?>" role="alert"><?php echo $mensaje; ?></div>
                    <?php } ?>
                    <form method="post" action="prueba1.php#inscripcion" class="formulario">
                        <div class="mb-3">
                            <label for="nombre" class="form-label">Nombre completo</label>
                            <input type="text" class="form-control" id="nombre" name="nombre" value="<?php echo htmlspecialchars($nombre); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="email" class="form-label">Correo electrónico</label>
                            <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>" required>
                        </div>
                        <div class="mb-4">
                            <label for="centro" class="form-label">Centro</label>
                            <select class="form-select" id="centro" name="centro" required>
                                <option value="">Elige tu centro</option>
                                <?php foreach ($centros as $centro) { ?>
                                <option value="<?php echo $centro["nombre"]; ?>" <?php if ($centro["nombre"] == $centroElegido) { echo "selected"; } ?>><?php echo $centro["nombre"]; ?></option>
                                <?php } ?>
                            </select>
                        </div>
                        <button type="submit" name="enviar" class="btn btn-feria">Enviar inscripción</button>
                    </form>
                </div>
            </div>
        </div>
      </section>

      <!-- PIE -->
      <footer class="pie">
        <div class="container">
            <p class="mb-2">&copy; <?php echo date("Y"); ?> <?php echo $titulo; ?></p>
            <a href="#">Acerca de</a><a href="#">Contacto</a><a href="#">Preguntas frecuentes</a><a href="#">Términos</a>
        </div>
      </footer>

      <script src="../bootstrap-5.3.8-dist/js/bootstrap.bundle.min.js"></script>
      <script>
        // la fecha de inicio la pasamos desde PHP (en milisegundos)
        var inicioFeria = <?php echo $timestampInicio * 1000; ?>;

        function dosCifras(n) {
            if (n < 10) {
                return "0" + n;
            }
            return "" + n;
        }

        function actualizarContador() {
            var falta = inicioFeria - new Date().getTime();
            if (falta < 0) {
                falta = 0;
            }

            var segundos = Math.floor(falta / 1000);
            var minutos = Math.floor(segundos / 60);
            var horas = Math.floor(minutos / 60);
            var dias = Math.floor(horas / 24);

            document.getElementById("dias").innerHTML = dosCifras(dias);
            document.getElementById("horas").innerHTML = dosCifras(horas % 24);
            document.getElementById("minutos").innerHTML = dosCifras(minutos % 60);
            document.getElementById("segundos").innerHTML = dosCifras(segundos % 60);
        }

        actualizarContador();
        setInterval(actualizarContador, 1000);
      </script>
    </body>
</html>