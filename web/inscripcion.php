<?php
$tituloPagina = "Inscripción";
require_once "config.php";
require_once __DIR__ . '/bd.php';

$centros = [];
$totalInscritos = null;
$mensaje = '';
$tipo = 'danger';
$nombre = '';
$email = '';
$centroElegido = '';
$enviado = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';

if ($enviado) {
    $nombre = trim(is_string($_POST['nombre'] ?? null) ? $_POST['nombre'] : '');
    $email = trim(is_string($_POST['email'] ?? null) ? $_POST['email'] : '');
    $centroElegido = is_string($_POST['centro'] ?? null) ? $_POST['centro'] : '';
}

try {
    $bd = conectarBD();
    $centros = $bd->query('SELECT id_centro, nombre FROM centros ORDER BY nombre')->fetchAll();
    $totalInscritos = (int) $bd->query('SELECT COUNT(*) FROM inscripciones')->fetchColumn();

    if (!$centros) {
        $mensaje = 'Todavía no hay centros disponibles para la inscripción.';
    } elseif ($enviado) {
        if (!preg_match('/\A.{1,150}\z/u', $nombre)) {
            $mensaje = 'Introduce un nombre de entre 1 y 150 caracteres.';
        } elseif (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $mensaje = 'El correo electrónico no es válido.';
        } elseif (!array_key_exists($centroElegido, array_column($centros, 'nombre', 'id_centro'))) {
            $mensaje = 'Elige un centro de la lista.';
        } else {
            $consulta = $bd->prepare(
                'INSERT INTO inscripciones (nombre_completo, email, id_centro) VALUES (?, ?, ?)'
            );
            $consulta->execute([$nombre, $email, (int) $centroElegido]);
            $totalInscritos++;
            $mensaje = '¡Inscripción guardada! Nos vemos en la feria, ' . $nombre . '.';
            $tipo = 'success';
            $nombre = $email = $centroElegido = '';
        }
    }
} catch (RuntimeException $error) {
    $mensaje = 'El formulario de inscripción no está disponible en este momento.';
}


require "header.php";
?>

      <section class="seccion">
        <div class="container">
            <h2 class="titulo-seccion">Inscríbete</h2>
            <p class="subtitulo-seccion">
                <?php if ($totalInscritos === null) { ?>
                    Inscripción a la feria.
                <?php } elseif ($totalInscritos === 0) { ?>
                    Sé la primera persona en inscribirte.
                <?php } elseif ($totalInscritos == 1) { ?>
                    Ya hay 1 persona inscrita. ¡Reserva tu plaza!
                <?php } else { ?>
                    Ya hay <?php echo $totalInscritos; ?> personas inscritas. ¡Reserva tu plaza!
                <?php } ?>
            </p>
            <div class="row justify-content-center">
                <div class="col-12 col-md-8 col-lg-6">
                    <?php if ($mensaje != "") { ?>
                        <div class="alert alert-<?php echo $tipo; ?>"><?php echo htmlspecialchars($mensaje, ENT_QUOTES, "UTF-8"); ?></div>
                    <?php } ?>
                    <form method="post" action="inscripcion.php" class="formulario">
                        <div class="mb-3">
                            <label for="nombre" class="form-label">Nombre completo</label>
                            <input type="text" class="form-control" id="nombre" name="nombre" maxlength="150" value="<?php echo htmlspecialchars($nombre); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="email" class="form-label">Correo electrónico</label>
                            <input type="email" class="form-control" id="email" name="email" maxlength="254" value="<?php echo htmlspecialchars($email); ?>" required>
                        </div>
                        <div class="mb-4">
                            <label for="centro" class="form-label">Centro</label>
                            <select class="form-select" id="centro" name="centro" required>
                                <option value="">Elige tu centro</option>
                                <?php foreach ($centros as $centro) { ?>
                                <option value="<?php echo (int) $centro['id_centro']; ?>"<?php if ($centroElegido === (string) $centro['id_centro']) { echo ' selected'; } ?>>
                                    <?php echo htmlspecialchars($centro['nombre'], ENT_QUOTES, 'UTF-8'); ?>
                                </option>
                                <?php } ?>
                            </select>
                        </div>
                        <button type="submit" name="enviar" class="btn btn-feria w-100"<?php if (!$centros) { echo " disabled"; } ?>>Enviar inscripción</button>
                    </form>
                </div>
            </div>
        </div>
      </section>

<?php require "footer.php"; ?>
    </body>
</html>