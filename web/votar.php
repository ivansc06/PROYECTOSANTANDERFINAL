<?php
require_once __DIR__ . '/lib/auth.php';
require_once __DIR__ . '/lib/consultas.php';
$cuenta = usuario_actual();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $visitante = requiere_rol('visitante');
    exigir_csrf();
    $resultado = votar((int) $visitante['id'], (int) campo_post('centro_id'), campo_post('categoria'));
    flash($resultado === VOTO_OK ? 'ok' : 'error', VOTO_MENSAJES[$resultado]);
    redirigir('votar.php');
}
$estado = estado_votacion();
$categoriasVoto = categorias_listar();
$puedeVotar = $estado === 'abierta' && $cuenta && $cuenta['rol'] === 'visitante' && $cuenta['verificado'];
$centrosVoto = $puedeVotar ? centros_listar() : [];
$misVotos = $puedeVotar ? votos_de_usuario((int) $cuenta['id']) : [];
$tituloPagina = 'Votación';
require __DIR__ . '/header.php';
?>
<section class="seccion"><div class="container">
    <h1 class="titulo-seccion"><?= $estado === 'finalizada' ? 'Resultados de la votación' : 'Vota por los stands' ?></h1>
    <p class="subtitulo-seccion"><?= $estado === 'finalizada' ? 'Recuento final de los votos por categoría.' : 'Cada visitante verificado puede elegir un centro en cada categoría.' ?></p>
    <?php flash_mostrar(); ?>
    <?php if ($estado === 'pendiente') { ?>
        <p class="alert alert-info">La votación aún no se ha abierto.</p>
    <?php } elseif ($estado === 'abierta' && !$cuenta) { ?>
        <p class="alert alert-info"><a href="login.php">Inicia sesión</a> para votar o <a href="registro.php">regístrate como visitante</a>.</p>
    <?php } elseif ($estado === 'abierta' && !$puedeVotar) { ?>
        <p class="alert alert-info"><?= $cuenta['rol'] === 'visitante' ? 'La organización tiene que verificar tu cuenta para que puedas votar.' : 'La votación está reservada a las cuentas de visitante.' ?></p>
    <?php } ?>
    <div class="row g-4">
        <?php foreach ($categoriasVoto as $cat) { ?>
        <section class="col-lg-4"><div class="formulario h-100">
            <h2 class="h4"><?= h($cat['nombre']) ?></h2>
            <p><?= h($cat['descripcion']) ?></p>
            <?php if ($estado === 'finalizada') { ?>
                <?php $clasificacion = array_filter(votos_resultados($cat['clave']), fn($fila) => $fila['votos'] > 0); ?>
                <?php if (!$clasificacion) { ?><p>Sin votos registrados.</p><?php } else { ?>
                    <ol class="list-group list-group-numbered">
                    <?php $posicion = 0; $anterior = null; $indice = 0; foreach ($clasificacion as $fila) {
                        ++$indice;
                        if ($anterior !== $fila['votos']) { $posicion = $indice; }
                        $anterior = $fila['votos'];
                    ?>
                        <li value="<?= $posicion ?>" class="d-flex justify-content-between border-bottom py-2 gap-3" data-anim="subir">
                            <span><?= $posicion ?>. <?= h($fila['nombre']) ?><?= $fila['ejemplo'] && stripos($fila['nombre'], 'ejemplo') === false ? ' · EJEMPLO' : '' ?></span>
                            <strong class="text-nowrap"><?= $fila['votos'] ?> <?= $fila['votos'] === 1 ? 'voto' : 'votos' ?></strong>
                        </li>
                    <?php } ?></ol>
                <?php } ?>
            <?php } elseif (isset($misVotos[$cat['clave']])) { ?>
                <p><strong>Voto registrado.</strong></p>
            <?php } elseif ($puedeVotar) { ?>
                <form method="post">
                    <?= csrf_campo() ?>
                    <input type="hidden" name="categoria" value="<?= h($cat['clave']) ?>">
                    <label class="form-label" for="centro-<?= h($cat['clave']) ?>">Centro para <?= h($cat['nombre']) ?></label>
                    <select class="form-select mb-3" id="centro-<?= h($cat['clave']) ?>" name="centro_id" required>
                        <option value="">Elige un stand</option>
                        <?php foreach ($centrosVoto as $c) { ?><option value="<?= (int) $c['id'] ?>"><?= h($c['nombre']) ?><?= $c['ejemplo'] && stripos($c['nombre'], 'ejemplo') === false ? ' · EJEMPLO' : '' ?></option><?php } ?>
                    </select>
                    <button class="btn btn-feria" type="submit">Registrar voto</button>
                </form>
            <?php } ?>
        </div></section>
        <?php } ?>
    </div>
</div></section>
<?php require __DIR__ . '/footer.php'; ?>
</body></html>
