<?php
// Votación de la feria: UN formulario con las tres categorías (en orden) y, en cada una, las 20 empresas de empresas.txt.
// Abajo, un resumen que se actualiza al elegir y el botón «Enviar mis votos» (js/votar.js). Al enviar, una ventana
// de confirmación (<dialog>); sin JavaScript, el servidor enseña una página de confirmación equivalente.
// Un único POST guarda los 3 votos en una transacción (votar_todos): o se guardan todos o ninguno.
require_once __DIR__ . '/lib/auth.php';
require_once __DIR__ . '/lib/consultas.php';

const COOKIE_AVISO_VOTO = 'feria_aviso_voto';

$categoriasVoto = categorias_listar();
$empresasVoto = empresas_votables();
$paso = 'formulario';          // formulario | confirmar (sin JS)
$elegidas = [];                // [categoria => clave de empresa] que se vuelve a marcar si hay que repetir el formulario

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $visitante = requiere_rol('visitante');
    exigir_csrf();
    foreach ($categoriasVoto as $cat) {
        $valor = is_array($_POST['voto'] ?? null) ? ($_POST['voto'][$cat['clave']] ?? '') : '';
        if (is_string($valor) && $valor !== '') {
            $elegidas[$cat['clave']] = $valor;
        }
    }
    if (campo_post('revisar') === '1') {
        // «Revisar» en la página de confirmación: vuelve al formulario con lo elegido
    } elseif (campo_post('confirmado') === '1') {
        $resultado = votar_todos((int) $visitante['id'], $elegidas);
        if ($resultado === VOTO_OK) {
            flash('ok', '¡Tus votos se han registrado! Gracias por participar.');
            redirigir('votar.php#votos');
        }
        flash('error', VOTO_MENSAJES[$resultado]);
        if ($resultado === VOTO_DUPLICADO) {
            redirigir('votar.php#votos');
        }
    } else {
        // Envío sin JavaScript: primero se pide confirmación (si falta algo, se vuelve al formulario con el aviso)
        $valido = votos_validar($elegidas);
        if ($valido === VOTO_OK) {
            $paso = 'confirmar';
        } else {
            flash('error', VOTO_MENSAJES[$valido]);
        }
    }
}

// «No volver a mostrar» sin JavaScript (con JS lo hace usuario.js sin recargar)
if (($_GET['aviso'] ?? '') === 'no') {
    setcookie(COOKIE_AVISO_VOTO, 'no', ['expires' => time() + 365 * 86400, 'path' => '/', 'samesite' => 'Lax', 'httponly' => false]);
    redirigir('votar.php#votos');
}

$cuenta = usuario_actual();
$estado = estado_votacion();
$esVisitante = $cuenta && $cuenta['rol'] === 'visitante';
$misVotos = $esVisitante ? votos_de_usuario((int) $cuenta['id']) : [];
$yaVoto = $esVisitante && count(array_intersect_key($misVotos, array_flip(array_column($categoriasVoto, 'clave')))) === count($categoriasVoto);
$puedeVotar = $estado === 'abierta' && $esVisitante && $cuenta['verificado'] && !$yaVoto;
$mostrarAviso = !$cuenta && $estado !== 'finalizada' && ($_COOKIE[COOKIE_AVISO_VOTO] ?? '') !== 'no';
$totalEmpresas = count($empresasVoto);

$tituloPagina = 'Votación';
require __DIR__ . '/header.php';
require_once __DIR__ . '/robot-guia.php';

/** Lista de empresas solo para mirar (sin cuenta, plazo cerrado o cuenta sin verificar). */
function lista_empresas_lectura(array $empresas, ?string $marcada = null): string
{
    $html = '<ul class="voto-lista">';
    foreach ($empresas as $clave => $e) {
        $esMia = $clave === $marcada;
        $html .= '<li' . ($esMia ? ' class="es-mi-voto"' : '') . '><a href="empresa.php?id=' . (int) $e['id'] . '">'
            . '<span class="voto-nombre">' . h($e['nombre']) . '</span>'
            . '<span class="voto-meta">' . h($e['sector']) . ' · ' . h($e['centro']) . '</span>'
            . ($esMia ? '<span class="voto-sello">Tu voto</span>' : '')
            . '</a></li>';
    }
    return $html . '</ul>';
}

/** Resumen de tres elecciones en modo lectura: una fila por premio con la empresa elegida. */
function resumen_votos(array $categorias, array $empresas, array $elegidas, string $clase = 'voto-resumen-lista'): string
{
    $html = '<ul class="' . h($clase) . '">';
    foreach ($categorias as $cat) {
        $e = $empresas[$elegidas[$cat['clave']] ?? ''] ?? null;
        $html .= '<li' . ($e ? ' class="hecho"' : '') . '><span>' . h($cat['nombre']) . '</span> '
            . '<strong>' . ($e ? h($e['nombre']) . ' <small>' . h($e['sector']) . ' · ' . h($e['centro']) . '</small>' : 'Sin elegir') . '</strong></li>';
    }
    return $html . '</ul>';
}
?>
<section class="seccion pagina-votar"><div class="container">
    <div class="reel-cabecera">
        <div>
            <?= titulo_pagina($estado === 'finalizada' ? 'Resultados de la <em>votación</em>' : 'Vota a tus <em>empresas</em>', '', ['nivel' => 'h1']) ?>
            <p class="reel-sub"><?= $estado === 'finalizada' ? 'Recuento final por categoría.' : 'Tres premios, ' . $totalEmpresas . ' empresas y un voto por premio.' ?></p>
        </div>
        <?= robot_guia($estado === 'finalizada' ? 'Mira quién ha ganado' : 'Elige tus tres favoritas') ?>
    </div>

    <div id="votos" class="votos-zona" tabindex="-1">
    <?php flash_mostrar(); ?>

    <?php if ($mostrarAviso) { ?>
        <section class="aviso-voto" id="aviso-voto" aria-labelledby="aviso-voto-titulo" data-aviso-voto>
            <h2 id="aviso-voto-titulo" class="h5">Para votar, entra con tu cuenta</h2>
            <p><?= $estado === 'abierta' ? 'Puedes mirar las empresas sin cuenta, pero el voto es de una persona por premio.' : 'La votación aún no ha empezado; cuando abra, necesitarás tu cuenta.' ?> ¿Quieres ir a iniciar sesión?</p>
            <div class="aviso-voto-acciones">
                <a class="btn btn-acceso" href="login.php?volver=votar.php">Sí, iniciar sesión</a>
                <a class="btn btn-feria-borde" href="votar.php?aviso=no" data-aviso-ocultar>No volver a mostrar</a>
            </div>
            <p class="aviso-voto-nota">¿Sin cuenta? <a href="registro.php?volver=votar.php">Créala en un minuto</a>.</p>
        </section>
    <?php } ?>
    <p class="visually-hidden" aria-live="polite" data-aviso-eco></p>

    <?php if (!bd_disponible()) { ?>
        <p class="voto-estado" role="alert"><strong>La votación no está disponible ahora mismo.</strong> Inténtalo de nuevo en unos minutos. Mientras, echa un vistazo a las empresas que compiten.</p>
    <?php } elseif ($estado === 'pendiente') { ?>
        <p class="voto-estado"><strong>La votación todavía no está abierta.</strong> Mientras, echa un vistazo a las empresas que compiten.</p>
    <?php } elseif ($estado === 'abierta' && $cuenta && !$esVisitante) { ?>
        <p class="voto-estado">La votación es para visitantes: las cuentas de empresa y de organización no votan.</p>
    <?php } elseif ($estado === 'abierta' && $esVisitante && !$cuenta['verificado'] && !$yaVoto) { ?>
        <p class="voto-estado"><strong>Tu cuenta está en revisión.</strong> La organización la confirma antes de abrirte el voto; mientras, puedes ver las empresas.</p>
    <?php } ?>

    <?php if ($estado === 'finalizada') { ?>
        <div class="votos-resultados">
        <?php foreach ($categoriasVoto as $cat) {
            $clasificacion = array_filter(votos_resultados($cat['clave']), fn($fila) => $fila['votos'] > 0); ?>
            <section class="voto-cat" aria-labelledby="res-<?= h($cat['clave']) ?>">
                <h2 class="voto-cat-nombre" id="res-<?= h($cat['clave']) ?>"><?= h($cat['nombre']) ?></h2>
                <?php if (!$clasificacion) { ?><p class="voto-nota">No se registraron votos en esta categoría.</p><?php } else { ?>
                    <ol class="voto-ranking">
                    <?php $posicion = 0; $anterior = null; $indice = 0; foreach ($clasificacion as $fila) {
                        ++$indice;
                        if ($anterior !== $fila['votos']) { $posicion = $indice; }
                        $anterior = $fila['votos'];
                    ?>
                        <li value="<?= $posicion ?>">
                            <span><?= $posicion ?>. <?= h($fila['nombre']) ?></span>
                            <strong><span class="reel-votos" aria-hidden="true" data-reel-contar="<?= (int) $fila['votos'] ?>"><?= (int) $fila['votos'] ?></span><span class="visually-hidden"><?= (int) $fila['votos'] ?></span> <?= $fila['votos'] === 1 ? 'voto' : 'votos' ?></strong>
                        </li>
                    <?php } ?></ol>
                <?php } ?>
            </section>
        <?php } ?>
        </div>

    <?php } elseif ($yaVoto) { ?>
        <section class="voto-ya" aria-labelledby="voto-ya-titulo">
            <h2 id="voto-ya-titulo" class="voto-ya-titulo">Ya has votado</h2>
            <p class="voto-nota">Estos son tus votos. Solo se puede votar una vez por premio y no se pueden cambiar.</p>
            <?= resumen_votos($categoriasVoto, $empresasVoto, $misVotos) ?>
            <p><a class="btn btn-feria-borde" href="empresas.php">Ver todas las empresas</a></p>
        </section>

    <?php } elseif ($puedeVotar && $paso === 'confirmar') { ?>
        <section class="voto-ya" aria-labelledby="voto-conf-titulo">
            <h2 id="voto-conf-titulo" class="voto-ya-titulo">¿Seguro que quieres enviar tus votos?</h2>
            <p class="voto-nota">Solo se puede votar una vez por premio: después no podrás cambiarlos.</p>
            <?= resumen_votos($categoriasVoto, $empresasVoto, $elegidas) ?>
            <form method="post" class="voto-acciones">
                <?= csrf_campo() ?>
                <?php foreach ($elegidas as $categoria => $empresa) { ?>
                    <input type="hidden" name="voto[<?= h($categoria) ?>]" value="<?= h($empresa) ?>">
                <?php } ?>
                <button class="btn btn-voto" type="submit" name="confirmado" value="1">Sí, enviar</button>
                <button class="btn btn-feria-borde" type="submit" name="revisar" value="1" formnovalidate>Revisar</button>
            </form>
        </section>

    <?php } elseif ($puedeVotar) { ?>
        <form method="post" class="voto-form" data-voto-form novalidate>
            <?= csrf_campo() ?>
            <p class="voto-nota voto-guia">Elige <strong>una empresa</strong> en cada premio. Abajo ves el resumen y, cuando tengas las tres, puedes enviarlas.</p>
            <?php foreach ($categoriasVoto as $i => $cat) {
                $k = h($cat['clave']);
                $marcada = $elegidas[$cat['clave']] ?? ''; ?>
            <fieldset class="voto-premio" data-premio="<?= $k ?>" data-premio-nombre="<?= h($cat['nombre']) ?>">
                <legend>
                    <span class="voto-num" aria-hidden="true"><?= $i + 1 ?></span>
                    <span class="voto-cat-nombre"><?= h($cat['nombre']) ?></span>
                    <span class="voto-cat-desc"><?= h($cat['descripcion']) ?></span>
                </legend>
                <div class="voto-opciones">
                <?php foreach ($empresasVoto as $clave => $e) { $idOpcion = 'op-' . $k . '-' . h($clave); ?>
                    <div class="voto-opcion">
                        <input type="radio" name="voto[<?= $k ?>]" id="<?= $idOpcion ?>" value="<?= h($clave) ?>" required<?= $marcada === $clave ? ' checked' : '' ?>>
                        <label for="<?= $idOpcion ?>"><span class="voto-nombre"><?= h($e['nombre']) ?></span><span class="voto-meta"><?= h($e['sector']) ?> · <?= h($e['centro']) ?></span></label>
                    </div>
                <?php } ?>
                </div>
            </fieldset>
            <?php } ?>

            <section class="voto-resumen" aria-labelledby="voto-resumen-titulo">
                <h2 id="voto-resumen-titulo" class="voto-resumen-titulo">Resumen de tus votos</h2>
                <ul class="voto-resumen-lista">
                <?php foreach ($categoriasVoto as $cat) { $e = $empresasVoto[$elegidas[$cat['clave']] ?? ''] ?? null; ?>
                    <li<?= $e ? ' class="hecho"' : '' ?> data-resumen="<?= h($cat['clave']) ?>"><span><?= h($cat['nombre']) ?></span> <strong><?= $e ? h($e['nombre']) : 'Sin elegir' ?></strong></li>
                <?php } ?>
                </ul>
                <p class="voto-estado-envio" role="status" data-voto-estado></p>
                <div class="voto-enviar">
                    <button class="btn btn-voto" type="submit" data-voto-enviar>Enviar mis votos</button>
                    <span>Solo se puede votar una vez por premio.</span>
                </div>
            </section>
        </form>

        <dialog class="voto-dialogo" id="voto-dialogo" aria-labelledby="voto-dialogo-titulo" aria-describedby="voto-dialogo-texto" data-voto-dialogo>
            <h2 id="voto-dialogo-titulo" class="voto-ya-titulo">¿Seguro que quieres enviar tus votos?</h2>
            <p id="voto-dialogo-texto" class="voto-nota">Solo se puede votar una vez por premio: después no podrás cambiarlos.</p>
            <ul class="voto-resumen-lista" data-dialogo-resumen></ul>
            <div class="voto-acciones">
                <button type="button" class="btn btn-voto" data-dialogo-si>Sí, enviar</button>
                <button type="button" class="btn btn-feria-borde" data-dialogo-no autofocus>Revisar</button>
            </div>
        </dialog>
        <script src="<?= $raizWeb ?>js/votar.js" defer></script>

    <?php } else { ?>
        <section class="voto-ya" aria-labelledby="voto-ver-titulo">
            <h2 id="voto-ver-titulo" class="voto-ya-titulo">Las empresas que compiten</h2>
            <p class="voto-nota">Se vota en tres premios: <?= h(implode(', ', array_column($categoriasVoto, 'nombre'))) ?>. Pulsa una empresa para ver su ficha.</p>
            <?= lista_empresas_lectura($empresasVoto) ?>
        </section>
    <?php } ?>
    </div>
</div></section>
<?php require __DIR__ . '/footer.php'; ?>
</body></html>
