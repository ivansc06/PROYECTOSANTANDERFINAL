<?php
$tituloPagina = "Inicio";
require "header.php";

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
?>

      <!-- titulo -->
      <header class="cabecera portada-3d">
        <!-- escena 3D (js/escena-portada.js); sin WebGL, imagen fija -->
        <div class="escena-portada" data-escena-portada aria-hidden="true"></div>
        <div class="container portada-composicion">
          <div class="portada-texto">
            <span class="cabecera-etiqueta">III Feria Virtual · 2027</span>
            <h1><?php echo TITULO; ?></h1>
            <p class="portada-subtitulo"><?php echo SUBTITULO; ?></p>
            <p><?php echo LEMA; ?></p>
            <div class="portada-acciones">
                <a href="registro.php" class="btn btn-feria btn-inscripcion btn-grande">Inscríbete como Visitante</a>
                <a href="centros.php#stands-feria" class="btn btn-feria btn-feria-borde btn-grande">Acceder a los Stands</a>
            </div>
        </div>
        </div>
        <span class="portada-pista" aria-hidden="true">Desliza</span>
      </header>

      <section class="recorrido-feria" aria-labelledby="recorrido-titulo">
        <div class="container recorrido-interior">
          <div class="recorrido-foto">
            <h2 id="recorrido-titulo">Explora la feria</h2>
          </div>
          <div class="recorrido-enlaces">
            <a href="centros.php#titulo-red"><strong>Explora los centros La Salle</strong><span>Ubicación y estudios del directorio</span></a>
            <a href="programa.php"><strong>Recorre el programa</strong><span>Explora las citas en el mapa de la feria</span></a>
            <a href="concursos.php"><strong>Descubre los concursos</strong><span>Vídeos y propuestas creativas</span></a>
          </div>
        </div>
      </section>

      <!-- contador -->
      <section class="contador-zona" data-anim="aparecer">
        <div class="container">
            <h2><?php echo $textoContador; ?></h2>
            <div class="contador" role="timer" aria-live="off" aria-label="Cuenta atrás hasta el 3 de febrero de 2027">
                <div class="contador-caja"><span class="contador-numero" id="dias">00</span><span class="contador-texto">Días</span></div>
                <div class="contador-caja"><span class="contador-numero" id="horas">00</span><span class="contador-texto">Horas</span></div>
                <div class="contador-caja"><span class="contador-numero" id="minutos">00</span><span class="contador-texto">Minutos</span></div>
                <div class="contador-caja"><span class="contador-numero" id="segundos">00</span><span class="contador-texto">Segundos</span></div>
            </div>
            <a href="registro.php" class="inscribete">Inscríbete como Visitante</a>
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