<?php
$raizWeb = '../';
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/consultas.php';
require_once __DIR__ . '/../lib/subidas.php';
requiere_rol('admin');

function fecha_de_formulario(string $texto): string
{
    if ($texto === '') {
        return '';
    }
    $fecha = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $texto, new DateTimeZone(FERIA_ZONA));
    if (!$fecha || $fecha->format('Y-m-d\TH:i') !== $texto) {
        throw new DomainException('Introduce una fecha y hora válidas de Madrid.');
    }
    return $fecha->format('Y-m-d H:i:s');
}

function cambiar_plazo(PDO $pdo): void
{
    $modo = campo_post('modo');
    if (!in_array($modo, ['abrir', 'cerrar'], true)) {
        throw new DomainException('Elige abrir o cerrar la votación.');
    }
    $estadoAnterior = estado_votacion();
    if ($modo === 'cerrar') {
        $ajustes = ['votacion_abierta' => $estadoAnterior === 'pendiente' ? '0' : 'cerrada'];
    } else {
        $inicio = fecha_de_formulario(campo_post('inicio'));
        $fin = fecha_de_formulario(campo_post('fin'));
        if ($fin !== '' && ($fin <= $inicio || $fin <= ahora())) {
            throw new DomainException('El cierre debe ser posterior al inicio y a la hora actual.');
        }
        $ajustes = ['votacion_abierta' => '1', 'votacion_inicio' => $inicio, 'votacion_fin' => $fin];
    }
    $guardar = $pdo->prepare('UPDATE ajustes SET valor = ? WHERE clave = ?');
    foreach ($ajustes as $clave => $valor) {
        $guardar->execute([$valor, $clave]);
    }
}

function asignar_stand(PDO $pdo): void
{
    $plaza = campo_post('centro');
    $nombre = trim(campo_post('nombre'));
    if ($plaza !== 'nuevo' && (!ctype_digit($plaza) || (int) $plaza < 1)) {
        throw new DomainException('Selecciona el stand que quieres asignar.');
    }
    if ($nombre !== '' || $plaza === 'nuevo') {
        [, $errores] = centro_validar(['nombre' => $nombre]);
        if ($errores) {
            throw new DomainException(implode(' ', $errores));
        }
    }
    $cuenta = crear_cuenta(campo_post('email'), campo_post('clave'), 'empresa', null, false, true);
    if (!$cuenta['ok']) {
        throw new DomainException(implode(' ', $cuenta['errores']));
    }
    if ($plaza === 'nuevo') {
        $pdo->prepare('INSERT INTO centros (nombre, usuario_id, ejemplo) VALUES (?, ?, 0)')->execute([$nombre, $cuenta['id']]);
        return;
    }
    if ($nombre === '') {
        $guardar = $pdo->prepare('UPDATE centros SET usuario_id = ? WHERE id = ? AND usuario_id IS NULL');
        $guardar->execute([$cuenta['id'], (int) $plaza]);
    } else {
        // Una plaza de prueba con votos no se puede reasignar a una organización distinta.
        $guardar = $pdo->prepare('UPDATE centros SET usuario_id = ?, nombre = ?, ejemplo = 0, siglas = NULL, descripcion = NULL
            WHERE id = ? AND ejemplo = 1 AND usuario_id IS NULL AND NOT EXISTS (SELECT 1 FROM votos WHERE centro_id = ?)');
        $guardar->execute([$cuenta['id'], $nombre, (int) $plaza, (int) $plaza]);
    }
    if ($guardar->rowCount() !== 1) {
        throw new DomainException('El stand debe estar libre. Solo se puede cambiar el nombre al confirmar una plaza de ejemplo sin votos.');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigir_csrf();
    $pdo = db();
    $pdo->beginTransaction();
    try {
        switch (campo_post('accion')) {
            case 'plazo':
                cambiar_plazo($pdo);
                $mensaje = 'Plazo de votación actualizado.';
                break;
            case 'stand':
                asignar_stand($pdo);
                $mensaje = 'Cuenta de expositor creada y vinculada al stand.';
                break;
            case 'verificar':
                $st = $pdo->prepare("UPDATE usuarios SET verificado = 1 WHERE id = ? AND rol = 'visitante' AND verificado = 0");
                $st->execute([(int) campo_post('id')]);
                $mensaje = $st->rowCount() ? 'Cuenta verificada.' : 'La cuenta ya no está pendiente.';
                break;
            case 'video':
                $visible = campo_post('visible');
                if (!in_array($visible, ['0', '1'], true)) {
                    throw new DomainException('Selecciona el estado del vídeo.');
                }
                $pdo->prepare('UPDATE videos SET aprobado = ? WHERE id = ?')->execute([(int) $visible, (int) campo_post('id')]);
                $mensaje = $visible === '1' ? 'Vídeo publicado en el stand.' : 'Vídeo retirado de la vista pública.';
                break;
            default:
                throw new DomainException('Acción desconocida.');
        }
        $pdo->commit();
        flash('ok', $mensaje);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($e instanceof DomainException) {
            flash('error', $e->getMessage());
        } elseif ($e instanceof PDOException && $e->getCode() === '23000') {
            flash('error', 'Comprueba que el nombre del centro y el correo de la cuenta estén disponibles.');
        } else {
            throw $e;
        }
    }
    redirigir('index.php');
}

$libres = db()->query('SELECT id, nombre, ejemplo FROM centros WHERE usuario_id IS NULL ORDER BY nombre')->fetchAll();
$pendientes = db()->query("SELECT id, email FROM usuarios WHERE rol = 'visitante' AND verificado = 0 ORDER BY id")->fetchAll();
$videosRevision = db()->query('SELECT v.id, v.titulo, v.ruta, v.enlace_externo, v.aprobado, c.nombre
    FROM videos v JOIN centros c ON c.id = v.centro_id ORDER BY v.aprobado, v.id DESC')->fetchAll();
$estado = estado_votacion();
$tituloPagina = 'Administración';
require __DIR__ . '/../header.php';
?>
<section class="seccion"><div class="container">
    <h1 class="titulo-seccion">Administración de la feria</h1>
    <?php flash_mostrar(); ?>
    <div class="row g-4">
        <section class="col-lg-6"><div class="formulario h-100">
            <h2 class="h4">Plazo de votación</h2>
            <p>Estado actual · <strong><?= h($estado) ?></strong></p>
            <form method="post">
                <?= csrf_campo() ?><input type="hidden" name="accion" value="plazo">
                <p>Horario de Madrid. Deja ambos campos vacíos para controlar el plazo de forma manual.</p>
                <label class="form-label" for="inicio">Apertura</label>
                <input class="form-control mb-2" id="inicio" name="inicio" type="datetime-local" value="<?= h(str_replace(' ', 'T', substr(ajuste_leer('votacion_inicio', ''), 0, 16))) ?>">
                <label class="form-label" for="fin">Cierre</label>
                <input class="form-control mb-3" id="fin" name="fin" type="datetime-local" value="<?= h(str_replace(' ', 'T', substr(ajuste_leer('votacion_fin', ''), 0, 16))) ?>">
                <button class="btn btn-feria" name="modo" value="abrir">Abrir o programar</button>
                <button class="btn btn-outline-secondary" name="modo" value="cerrar" formnovalidate>Cerrar votación</button>
            </form>
            <p class="mt-3"><a href="../votar.php">Ver la zona de votación</a></p>
        </div></section>
        <section class="col-lg-6"><div class="formulario h-100">
            <h2 class="h4">Alta de expositor</h2>
            <form method="post">
                <?= csrf_campo() ?><input type="hidden" name="accion" value="stand">
                <label class="form-label" for="centro">Stand</label>
                <select class="form-select mb-2" id="centro" name="centro" required>
                    <option value="">Elige una plaza</option>
                    <?php foreach ($libres as $c) { ?><option value="<?= (int) $c['id'] ?>"><?= h($c['nombre']) ?></option><?php } ?>
                    <option value="nuevo">Añadir un centro confirmado</option>
                </select>
                <label class="form-label" for="nombre">Nombre confirmado del centro</label>
                <input class="form-control" id="nombre" name="nombre" maxlength="150" aria-describedby="ayuda-nombre">
                <p class="form-text" id="ayuda-nombre">Rellénalo para crear un centro o convertir una plaza de ejemplo. En blanco se conserva la ficha actual.</p>
                <label class="form-label" for="email-empresa">Correo de acceso</label>
                <input class="form-control mb-2" id="email-empresa" name="email" type="email" maxlength="254" required autocomplete="off">
                <label class="form-label" for="clave-empresa">Contraseña de acceso (mínimo <?= CLAVE_MIN ?> caracteres)</label>
                <input class="form-control mb-3" id="clave-empresa" name="clave" type="password" minlength="<?= CLAVE_MIN ?>" required autocomplete="new-password">
                <button class="btn btn-feria">Crear cuenta y asignar stand</button>
            </form>
        </div></section>
        <section class="col-lg-6"><div class="formulario">
            <h2 class="h4">Verificación de visitantes</h2>
            <?php if (!$pendientes) { ?><p>No hay cuentas pendientes.</p><?php } else { ?>
            <p>Comprueba que el correo pertenece al visitante antes de verificarlo.</p>
            <?php foreach ($pendientes as $p) { ?>
                <form method="post" class="d-flex flex-wrap gap-2 justify-content-between align-items-center border-bottom py-2">
                    <?= csrf_campo() ?><input type="hidden" name="accion" value="verificar"><input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                    <span class="text-break"><?= h($p['email']) ?></span><button class="btn btn-feria">Verificar cuenta</button>
                </form>
            <?php } } ?>
        </div></section>
        <section class="col-lg-6"><div class="formulario">
            <h2 class="h4">Revisión de vídeos</h2>
            <?php if (!$videosRevision) { ?><p>Todavía no hay vídeos para revisar.</p><?php } ?>
            <?php foreach ($videosRevision as $v) {
                $enlaceRevision = $v['ruta'] ? '../' . subida_url($v['ruta']) : $v['enlace_externo'];
            ?>
            <article class="border-bottom py-2">
                <h3 class="h6"><?= h($v['titulo']) ?> · <?= h($v['nombre']) ?></h3>
                <p><?= $v['aprobado'] ? 'Publicado' : 'Pendiente de aprobación' ?> · <a href="<?= h($enlaceRevision) ?>" target="_blank" rel="noopener noreferrer">Revisar vídeo</a></p>
                <form method="post">
                    <?= csrf_campo() ?><input type="hidden" name="accion" value="video"><input type="hidden" name="id" value="<?= (int) $v['id'] ?>">
                    <button class="btn btn-feria" name="visible" value="<?= $v['aprobado'] ? 0 : 1 ?>"><?= $v['aprobado'] ? 'Retirar de la web' : 'Aprobar y publicar' ?></button>
                </form>
            </article>
            <?php } ?>
        </div></section>
    </div>
    <p class="mt-4"><a href="../mi-cuenta.php">Mi cuenta y cierre de sesión</a></p>
</div></section>
<?php require __DIR__ . '/../footer.php'; ?>
</body></html>
