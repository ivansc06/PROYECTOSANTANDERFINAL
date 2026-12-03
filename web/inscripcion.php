<?php
// Inscripción de una persona a un centro (formulario de David).
// Usa la conexión única db() de lib/db.php (MySQL en el servidor) y el CSRF de lib/auth.php.
// La cuenta de visitante, necesaria para votar, sigue siendo registro.php.
require_once __DIR__ . '/lib/auth.php';

$tituloPagina = 'Inscripción';
$centros = [];
$totalInscritos = null;
$mensaje = '';
$tipo = 'danger';
$nombre = '';
$email = '';
$centroElegido = '';

$enviado = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
if ($enviado) {
    exigir_csrf();
    $nombre = trim(campo_post('nombre'));
    $email = trim(campo_post('email'));
    $centroElegido = campo_post('centro');
}

try {
    $bd = db();
    $centros = $bd->query('SELECT id, nombre FROM centros ORDER BY nombre')->fetchAll();
    $totalInscritos = (int) $bd->query('SELECT COUNT(*) FROM inscripciones')->fetchColumn();

    if (!$centros) {
        $mensaje = 'Todavía no hay centros disponibles para la inscripción.';
    } elseif ($enviado) {
        if (!preg_match('/\A.{1,150}\z/u', $nombre)) {
            $mensaje = 'Introduce un nombre de entre 1 y 150 caracteres.';
        } elseif (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $mensaje = 'El correo electrónico no es válido.';
        } elseif (!array_key_exists($centroElegido, array_column($centros, 'nombre', 'id'))) {
            $mensaje = 'Elige un centro de la lista.';
        } else {
            $consulta = $bd->prepare('INSERT INTO inscripciones (nombre_completo, email, id_centro) VALUES (?, ?, ?)');
            $consulta->execute([$nombre, $email, (int) $centroElegido]);
            $totalInscritos++;
            $mensaje = '¡Inscripción guardada! Nos vemos en la feria, ' . $nombre . '.';
            $tipo = 'success';
            $nombre = $email = $centroElegido = '';
        }
    }
} catch (Throwable $error) {
    // El detalle (con claves o rutas) no se enseña al visitante: queda en el registro de errores del servidor.
    error_log('inscripcion.php: ' . $error->getMessage());
    $mensaje = 'El formulario de inscripción no está disponible en este momento.';
    $tipo = 'danger';
}

require __DIR__ . '/header.php';
?>

      <section class="seccion">
        <div class="container">
            <h1 class="titulo-seccion">Inscríbete</h1>
            <p class="subtitulo-seccion">
                <?php if ($totalInscritos === null) { ?>
                    Inscripción a la feria.
                <?php } elseif ($totalInscritos === 0) { ?>
                    Sé la primera persona en inscribirte.
                <?php } elseif ($totalInscritos === 1) { ?>
                    Ya hay 1 persona inscrita. ¡Reserva tu plaza!
                <?php } else { ?>
                    Ya hay <?= $totalInscritos ?> personas inscritas. ¡Reserva tu plaza!
                <?php } ?>
            </p>
            <div class="row justify-content-center">
                <div class="col-12 col-md-8 col-lg-6">
                    <?php if ($mensaje !== '') { ?>
                        <div class="alert alert-<?= h($tipo) ?>" role="alert"><?= h($mensaje) ?></div>
                    <?php } ?>
                    <form method="post" action="inscripcion.php" class="formulario">
                        <?= csrf_campo() ?>
                        <div class="mb-3">
                            <label for="nombre" class="form-label">Nombre completo</label>
                            <input type="text" class="form-control" id="nombre" name="nombre" maxlength="150" autocomplete="name" value="<?= h($nombre) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="email" class="form-label">Correo electrónico</label>
                            <input type="email" class="form-control" id="email" name="email" maxlength="254" autocomplete="email" value="<?= h($email) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="centro" class="form-label">Centro</label>
                            <select class="form-select" id="centro" name="centro" required>
                                <option value="">Elige tu centro</option>
                                <?php foreach ($centros as $centro) { ?>
                                <option value="<?= (int) $centro['id'] ?>"<?= $centroElegido === (string) $centro['id'] ? ' selected' : '' ?>><?= h($centro['nombre']) ?></option>
                                <?php } ?>
                            </select>
                        </div>
                        <p class="small mb-4">Usamos tu nombre y tu correo solo para organizar la feria. Más información en la <a href="privacidad.php">política de privacidad</a>.</p>
                        <button type="submit" name="enviar" class="btn btn-feria w-100"<?= $centros ? '' : ' disabled' ?>>Enviar inscripción</button>
                    </form>
                </div>
            </div>
        </div>
      </section>

<?php require __DIR__ . '/footer.php'; ?>
    </body>
</html>
