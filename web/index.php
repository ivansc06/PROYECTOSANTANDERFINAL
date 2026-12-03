<?php
$tituloPagina = "Inicio";
require "header.php";
require_once __DIR__ . "/robot-guia.php";

// fecha de la feria
$inicio = strtotime(FECHA_INICIO);
$faltan = $inicio - time();
if ($faltan <= 0) {
    $textoContador = "La feria ya ha comenzado";
} elseif ($faltan < 7 * 86400) {
    $textoContador = "¡Queda menos de una semana!";
} else {
    $textoContador = "Faltan para el inicio de la feria";
}

// titular (regla R2): el título oficial entero, pero solo 3 palabras en grande y «MATCH» destacada
$posGrande = strpos(TITULO, "BUSINESS");
$tituloPrevio = $posGrande === false ? "" : trim(substr(TITULO, 0, $posGrande));
$tituloGrande = $posGrande === false ? TITULO : substr(TITULO, $posGrande);
$tituloGrande = str_replace("MATCH", "<em>MATCH</em>", h($tituloGrande));

// cifras que cuentan al llegar (regla R9: 3 como máximo), sacadas de los datos reales de la web
$numEmpresas = count(leerEmpresas());
try {
    require_once __DIR__ . "/lib/consultas.php";
    $numCentros = count(centros_listar());
} catch (Throwable $e) {
    $numCentros = count(leerCentros());
}
$numConcursos = count($categorias);
$cifras = array(
    array($numEmpresas, $numEmpresas == 1 ? "empresa simulada" : "empresas simuladas", "empresas.php"),
    array($numCentros, $numCentros == 1 ? "centro en el pabellón" : "centros en el pabellón", "centros.php#stands-feria"),
    array($numConcursos, $numConcursos == 1 ? "concurso de vídeo" : "concursos de vídeo", "concursos.php"),
);
?>

      <!-- titulo: un único elemento enorme (la estrella 3D) y el titular corto ya en movimiento (R1) -->
      <header class="cabecera portada-3d">
        <!-- escena 3D (js/escena-portada.js); sin WebGL, imagen fija -->
        <div class="escena-portada" data-escena-portada data-reel-loop aria-hidden="true"></div>
        <div class="container portada-composicion">
          <div class="portada-reel">
            <h1 class="titular-portada">
              <?php if ($tituloPrevio !== "") { ?><span class="titular-previo"><?= h($tituloPrevio) ?></span><?php } ?>
              <span class="titular-grande"><?= $tituloGrande ?></span>
            </h1>
            <p class="portada-subtitulo"><?php echo SUBTITULO; ?></p>
            <div class="portada-acciones">
                <a href="inscripcion.php" class="btn btn-feria btn-inscripcion btn-grande">Inscríbete como Visitante</a>
                <a href="centros.php#stands-feria" class="btn btn-feria btn-feria-borde btn-grande">Acceder a los Stands</a>
            </div>
            <?= robot_guia("Pulsa y entra en la feria", "robot-portada") ?>
          </div>
        </div>
        <span class="portada-pista" aria-hidden="true">Desliza</span>
      </header>

      <!-- tres cifras que cuentan de 0 a N al llegar (R9) y el lema, fuera de la primera pantalla -->
      <section class="reel-cifras" aria-labelledby="cifras-titulo">
        <div class="container">
          <h2 id="cifras-titulo" class="visually-hidden">La feria en cifras</h2>
          <p class="reel-lema"><?php echo LEMA; ?></p>
          <ul class="reel-cifras-lista" data-reel-cascada>
            <?php foreach ($cifras as [$numero, $texto, $enlace]) { ?>
            <li>
              <a href="<?= h($enlace) ?>">
                <span class="reel-cifra" aria-hidden="true" data-reel-contar="<?= (int) $numero ?>"><?= (int) $numero ?></span>
                <span class="reel-cifra-texto"><span class="visually-hidden"><?= (int) $numero ?> </span><?= h($texto) ?></span>
              </a>
            </li>
            <?php } ?>
          </ul>
        </div>
      </section>

      <section class="recorrido-feria" aria-labelledby="recorrido-titulo">
        <div class="container recorrido-interior">
          <div class="recorrido-foto" data-reel-loop>
            <h2 id="recorrido-titulo">Explora la <em>feria</em></h2>
          </div>
          <div class="recorrido-enlaces" data-reel-cascada>
            <a href="centros.php#titulo-red"><strong>Explora los centros La Salle</strong><span>Ubicación y estudios del directorio</span></a>
            <a href="programa.php"><strong>Recorre el programa</strong><span>Explora las citas en el mapa de la feria</span></a>
            <a href="concursos.php"><strong>Descubre los concursos</strong><span>Vídeos y propuestas creativas</span></a>
          </div>
        </div>
      </section>

      <!-- contador: cierre con una acción de una palabra (R12) -->
      <section class="contador-zona" data-anim="aparecer">
        <div class="container">
            <h2><?php echo $textoContador; ?></h2>
            <div class="contador" role="timer" aria-live="off" aria-label="Cuenta atrás hasta el 3 de febrero de 2027">
                <div class="contador-caja"><span class="contador-numero" id="dias">00</span><span class="contador-texto">Días</span></div>
                <div class="contador-caja"><span class="contador-numero" id="horas">00</span><span class="contador-texto">Horas</span></div>
                <div class="contador-caja"><span class="contador-numero" id="minutos">00</span><span class="contador-texto">Minutos</span></div>
                <div class="contador-caja"><span class="contador-numero" id="segundos">00</span><span class="contador-texto">Segundos</span></div>
            </div>
            <a href="inscripcion.php" class="inscribete">Inscríbete<span class="visually-hidden"> como visitante</span></a>
        </div>
      </section>

<?php require "footer.php"; ?>

      <script>
        var inicio = <?php echo $inicio * 1000; ?>;

        function cifras(n) {
            if (n < 10) {
                return "0" + n;
            }
            return n;
        }

        function contador() {
            var falta = inicio - new Date().getTime();
            if (falta < 0) {
                falta = 0;
            }
            var seg = Math.floor(falta / 1000);
            var min = Math.floor(seg / 60);
            var horas = Math.floor(min / 60);
            var dias = Math.floor(horas / 24);

            document.getElementById("dias").innerHTML = cifras(dias);
            document.getElementById("horas").innerHTML = cifras(horas % 24);
            document.getElementById("minutos").innerHTML = cifras(min % 60);
            document.getElementById("segundos").innerHTML = cifras(seg % 60);
        }

        contador();
        setInterval(contador, 1000);
      </script>
    </body>
</html>
