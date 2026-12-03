<?php
// Votación de la feria: tres categorías y, dentro de cada una, las 20 empresas de empresas.txt.
// Cada categoría es un acordeón accesible (botón con aria-expanded + panel). La lógica está en js/usuario.js.
require_once __DIR__ . '/lib/auth.php';
require_once __DIR__ . '/lib/consultas.php';

const COOKIE_AVISO_VOTO = 'feria_aviso_voto';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $visitante = requiere_rol('visitante');
    exigir_csrf();
    $categoria = campo_post('categoria');
    $resultado = votar((int) $visitante['id'], campo_post('empresa'), $categoria);
    flash($resultado === VOTO_OK ? 'ok' : 'error', VOTO_MENSAJES[$resultado]);
    // si falla, se vuelve con esa categoría abierta
    $abrir = ($resultado !== VOTO_OK && preg_match('/^[a-z-]{1,40}$/', $categoria)) ? '?abrir=' . $categoria : '';
    redirigir('votar.php' . $abrir . '#votos');
}

// «No volver a mostrar» sin JavaScript (con JS lo hace usuario.js sin recargar)
if (($_GET['aviso'] ?? '') === 'no') {
    setcookie(COOKIE_AVISO_VOTO, 'no', ['expires' => time() + 365 * 86400, 'path' => '/', 'samesite' => 'Lax', 'httponly' => false]);
    redirigir('votar.php#votos');
}

$cuenta = usuario_actual();
$estado = estado_votacion();
$categoriasVoto = categorias_listar();
$empresasVoto = empresas_votables();
$esVisitante = $cuenta && $cuenta['rol'] === 'visitante';
$puedeVotar = $estado === 'abierta' && $esVisitante && $cuenta['verificado'];
$misVotos = $esVisitante ? votos_de_usuario((int) $cuenta['id']) : [];
$abrir = is_string($_GET['abrir'] ?? null) ? $_GET['abrir'] : '';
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
?>
<noscript><style>.voto-cat-panel[hidden] { display: block !important; } .voto-cat-boton .voto-flecha { display: none; }</style></noscript>
<section class="seccion pagina-votar"><div class="container">
    <div class="reel-cabecera">
        <div>
            <?= titulo_pagina($estado === 'finalizada' ? 'Resultados de la <em>votación</em>' : 'Vota a tus <em>empresas</em>', '', ['nivel' => 'h1']) ?>
            <p class="reel-sub"><?= $estado === 'finalizada' ? 'Recuento final por categoría.' : 'Tres premios, ' . $totalEmpresas . ' empresas y un voto por premio.' ?></p>
        </div>
        <?= robot_guia($estado === 'finalizada' ? 'Mira quién ha ganado' : 'Abre un premio y elige') ?>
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
    <?php } elseif ($estado === 'abierta' && $esVisitante && !$cuenta['verificado']) { ?>
        <p class="voto-estado"><strong>Tu cuenta está en revisión.</strong> La organización la confirma antes de abrirte el voto; mientras, puedes ver las empresas.</p>
    <?php } ?>

    <?php if ($esVisitante && $estado !== 'finalizada') { ?>
        <section class="mis-votos" id="mis-votos" aria-labelledby="mis-votos-titulo">
            <h2 id="mis-votos-titulo" class="h6">Mis votos <span><?= count($misVotos) ?> de <?= count($categoriasVoto) ?></span></h2>
            <ul>
            <?php foreach ($categoriasVoto as $cat) { $voto = $misVotos[$cat['clave']] ?? null; ?>
                <li class="<?= $voto ? 'hecho' : '' ?>"><span><?= h($cat['nombre']) ?></span> <strong><?= $voto ? h($empresasVoto[$voto]['nombre'] ?? $voto) : 'Sin votar' ?></strong></li>
            <?php } ?>
            </ul>
        </section>
    <?php } ?>

    <div class="votos-acordeon" data-acordeon>
        <?php foreach ($categoriasVoto as $cat) {
            $k = h($cat['clave']);
            $voto = $misVotos[$cat['clave']] ?? null;
            $abierto = $abrir === $cat['clave'];
            if ($estado === 'finalizada') {
                $chip = 'Ver resultado';
            } elseif ($voto) {
                $chip = 'Votado: ' . ($empresasVoto[$voto]['nombre'] ?? $voto);
            } elseif ($puedeVotar) {
                $chip = 'Elige entre ' . $totalEmpresas;
            } else {
                $chip = $totalEmpresas . ' empresas';
            }
        ?>
        <section class="voto-cat<?= $voto ? ' votada' : '' ?>">
            <h2 class="voto-cat-titulo">
                <button type="button" class="voto-cat-boton" id="cat-boton-<?= $k ?>" aria-expanded="<?= $abierto ? 'true' : 'false' ?>" aria-controls="cat-panel-<?= $k ?>">
                    <span class="voto-cat-texto">
                        <span class="voto-cat-nombre"><?= h($cat['nombre']) ?></span>
                        <span class="voto-cat-desc"><?= h($cat['descripcion']) ?></span>
                    </span>
                    <span class="voto-cat-chip"><?= h($chip) ?></span>
                    <svg class="voto-flecha" viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" focusable="false"><path d="M6 9l6 6 6-6" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </button>
            </h2>
            <div class="voto-cat-panel" id="cat-panel-<?= $k ?>" role="region" aria-labelledby="cat-boton-<?= $k ?>"<?= $abierto ? '' : ' hidden' ?>>
            <?php if ($estado === 'finalizada') { ?>
                <?php $clasificacion = array_filter(votos_resultados($cat['clave']), fn($fila) => $fila['votos'] > 0); ?>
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
            <?php } elseif ($voto) { ?>
                <p class="voto-nota">Tu voto es para <strong><?= h($empresasVoto[$voto]['nombre'] ?? $voto) ?></strong>. Es un voto por premio y queda guardado.</p>
                <?= lista_empresas_lectura($empresasVoto, $voto) ?>
            <?php } elseif ($puedeVotar) { ?>
                <form method="post" class="voto-form">
                    <?= csrf_campo() ?>
                    <input type="hidden" name="categoria" value="<?= $k ?>">
                    <fieldset>
                        <legend class="voto-nota">Elige una empresa para «<?= h($cat['nombre']) ?>»:</legend>
                        <div class="voto-opciones">
                        <?php foreach ($empresasVoto as $clave => $e) { $idOpcion = 'op-' . $k . '-' . h($clave); ?>
                            <div class="voto-opcion">
                                <input type="radio" name="empresa" id="<?= $idOpcion ?>" value="<?= h($clave) ?>" required>
                                <label for="<?= $idOpcion ?>"><span class="voto-nombre"><?= h($e['nombre']) ?></span><span class="voto-meta"><?= h($e['sector']) ?> · <?= h($e['centro']) ?></span></label>
                            </div>
                        <?php } ?>
                        </div>
                    </fieldset>
                    <div class="voto-enviar">
                        <button class="btn btn-feria" type="submit">Votar<span class="visually-hidden"> en <?= h($cat['nombre']) ?></span></button>
                        <span>Solo se puede votar una vez por premio.</span>
                    </div>
                </form>
            <?php } else { ?>
                <?= lista_empresas_lectura($empresasVoto) ?>
            <?php } ?>
            </div>
        </section>
        <?php } ?>
    </div>
    </div>
</div></section>
<?php require __DIR__ . '/footer.php'; ?>
</body></html>
