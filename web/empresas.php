<?php
$tituloPagina = "Empresas";
require "header.php";

$empresas = leerEmpresas();
$centros = leerCentros();
?>

      <section class="seccion pagina-empresas">
        <div class="container">
            <h2 class="titulo-seccion" data-anim="subir">Directorio de empresas</h2>
            <p class="subtitulo-seccion">Stands virtuales de las empresas simuladas de los alumnos. <span class="etiqueta etiqueta-aviso">Ejemplo</span> Las empresas que ves ahora son ficticias, para probar la web.</p>

            <form class="filtros" role="search" onsubmit="return false;">
                <div class="filtro">
                    <label for="buscador">Buscar empresa</label>
                    <input type="search" id="buscador" placeholder="Nombre, sector o descripción" autocomplete="off">
                </div>
                <div class="filtro">
                    <label for="filtro-centro">Colegio</label>
                    <select id="filtro-centro">
                        <option value="">Todos los colegios</option>
                        <?php foreach ($centros as $centro) { ?>
                        <option value="<?php echo $centro["nombre"]; ?>"><?php echo $centro["nombre"]; ?></option>
                        <?php } ?>
                    </select>
                </div>
            </form>
            <p class="resultados" id="resultados" role="status" aria-live="polite"><?php echo count($empresas); ?> empresas</p>

            <?php if (count($empresas) == 0) { ?>
                <p>Directorio de empresas pendiente de confirmación.</p>
            <?php } ?>
            <div class="rejilla-empresas" id="rejilla-empresas">
                <?php foreach ($empresas as $empresa) { ?>
                <article class="tarjeta-empresa" data-anim="subir" data-tilt data-nombre="<?php echo $empresa["nombre"]; ?>" data-centro="<?php echo $empresa["centro"]; ?>" data-sector="<?php echo $empresa["sector"]; ?>" data-info="<?php echo $empresa["info"]; ?>">
                    <div class="empresa-logo">
                        <?php if ($empresa["logo"] != "" && file_exists(RUTA_WEB . CARPETA_IMG . $empresa["logo"])) { ?>
                            <img src="<?php echo CARPETA_IMG . $empresa["logo"]; ?>" alt="Logotipo de <?php echo $empresa["nombre"]; ?>">
                        <?php } else { ?>
                            <span aria-hidden="true"><?php echo $empresa["siglas"]; ?></span>
                        <?php } ?>
                    </div>
                    <div class="empresa-cuerpo">
                        <span class="etiqueta">Empresa simulada</span>
                        <h3><?php echo $empresa["nombre"]; ?></h3>
                        <p class="empresa-centro"><?php echo $empresa["centro"]; ?></p>
                        <p class="empresa-sector"><?php echo $empresa["sector"]; ?></p>
                        <a class="btn btn-feria btn-feria-amarillo btn-stand" href="empresa.php?id=<?php echo $empresa["id"]; ?>">Entrar al Stand (Sala Virtual)</a>
                    </div>
                </article>
                <?php } ?>
            </div>
            <p class="sin-resultados" id="sin-resultados" hidden>No hay empresas que coincidan con la búsqueda.</p>
        </div>
      </section>

<?php require "footer.php"; ?>

      <script>
        // buscador y filtro por colegio, sin recargar la pagina
        var buscador = document.getElementById("buscador");
        var filtroCentro = document.getElementById("filtro-centro");
        var tarjetas = document.querySelectorAll(".tarjeta-empresa");

        function filtrar() {
            var texto = buscador.value.toLowerCase().trim();
            var centro = filtroCentro.value;
            var visibles = 0;
            for (var i = 0; i < tarjetas.length; i++) {
                var t = tarjetas[i];
                var contenido = (t.getAttribute("data-nombre") + " " + t.getAttribute("data-sector") + " " + t.getAttribute("data-info")).toLowerCase();
                var coincide = contenido.indexOf(texto) != -1 && (centro == "" || t.getAttribute("data-centro") == centro);
                t.hidden = !coincide;
                if (coincide) {
                    visibles++;
                }
            }
            document.getElementById("resultados").textContent = visibles + (visibles == 1 ? " empresa" : " empresas");
            document.getElementById("sin-resultados").hidden = visibles != 0;
        }
        buscador.addEventListener("input", filtrar);
        filtroCentro.addEventListener("change", filtrar);
      </script>
    </body>
</html>
