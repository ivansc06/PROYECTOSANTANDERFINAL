<?php
$tituloPagina = 'Inscripción';
require __DIR__ . '/header.php';
$centros = leerCentros();
?>

      <section class="seccion">
        <div class="container">
            <h1 class="titulo-seccion">Inscríbete</h1>
            <p class="subtitulo-seccion">Inscripción de demostración a la feria. Los datos se descartan al confirmar.</p>
            <div class="row justify-content-center">
                <div class="col-12 col-md-8 col-lg-6">
                    <?php if ($centros) { ?>
                    <div class="alert alert-success" id="inscripcion-confirmacion" tabindex="-1" hidden>
                        <strong>¡Inscripción completada!</strong> Ya figuras como inscrito en esta demostración.
                    </div>
                    <!-- Los campos no tienen atributo name: sus valores nunca se envían al servidor. -->
                    <form id="formulario-inscripcion" class="formulario" autocomplete="off">
                        <div class="mb-3">
                            <label for="nombre" class="form-label">Nombre completo</label>
                            <input type="text" class="form-control" id="nombre" maxlength="150" pattern=".*\S.*" required>
                        </div>
                        <div class="mb-3">
                            <label for="email" class="form-label">Correo electrónico</label>
                            <input type="email" class="form-control" id="email" maxlength="254" required>
                        </div>
                        <div class="mb-3">
                            <label for="centro" class="form-label">Centro</label>
                            <select class="form-select" id="centro" required>
                                <option value="">Elige tu centro</option>
                                <?php foreach ($centros as $centro) { ?>
                                <option><?= $centro['nombre'] ?></option>
                                <?php } ?>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-feria w-100" disabled>Inscribirse</button>
                        <noscript><p class="mt-3 mb-0">Activa JavaScript para probar la inscripción.</p></noscript>
                    </form>
                    <script>
                        const formularioInscripcion = document.getElementById('formulario-inscripcion');
                        const confirmacionInscripcion = document.getElementById('inscripcion-confirmacion');

                        formularioInscripcion.addEventListener('submit', function (evento) {
                            evento.preventDefault();
                            formularioInscripcion.reset();
                            formularioInscripcion.hidden = true;
                            confirmacionInscripcion.hidden = false;
                            confirmacionInscripcion.focus();
                        });

                        formularioInscripcion.querySelector('button').disabled = false;
                    </script>
                    <?php } else { ?>
                    <p class="alert alert-info" role="status">Todavía no hay centros disponibles para la inscripción.</p>
                    <?php } ?>
                </div>
            </div>
        </div>
      </section>

<?php require __DIR__ . '/footer.php'; ?>
    </body>
</html>
