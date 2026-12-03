<?php
require_once __DIR__ . '/lib/auth.php';
require_once __DIR__ . '/lib/consultas.php';
$cuenta = requiere_login();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigir_csrf();
    logout();
    redirigir('index.php');
}
$tituloPagina = 'Mi cuenta';
require __DIR__ . '/header.php';
?>
<section class="seccion"><div class="container">
    <h1 class="titulo-seccion">Mi cuenta</h1>
    <div class="formulario col-lg-7 mx-auto">
        <?php flash_mostrar(); ?>
        <p><?= h($cuenta['email']) ?></p>
        <?php if ($cuenta['rol'] === 'visitante') { ?>
            <h2 class="h4">Tu votación</h2>
            <p><?= $cuenta['verificado'] ? 'Cuenta verificada.' : 'La organización tiene pendiente verificar tu cuenta. Podrás votar en cuanto la verifique y se abra el plazo.' ?></p>
            <?php $misVotos = votos_de_usuario((int) $cuenta['id']); ?>
            <?php $empresasVoto = empresas_votables(); $yaVoto = count($misVotos) >= count(categorias_listar()); ?>
            <ul class="mi-cuenta-votos"><?php foreach (categorias_listar() as $cat) { $e = $empresasVoto[$misVotos[$cat['clave']] ?? ''] ?? null; ?>
                <li><?= h($cat['nombre']) ?> · <?= $e ? '<strong>' . h($e['nombre']) . '</strong>' : (isset($misVotos[$cat['clave']]) ? 'Voto registrado' : 'Pendiente de votar') ?></li>
            <?php } ?></ul>
            <a class="btn btn-feria" href="votar.php"><?= $yaVoto ? 'Ver mis votos' : 'Ir a la votación' ?></a>
        <?php } else { ?>
            <a class="btn btn-feria" href="<?= pagina_de_rol($cuenta['rol']) ?>">Abrir mi panel</a>
        <?php } ?>
        <form method="post" class="mt-4"><?= csrf_campo() ?><button type="submit" class="btn btn-outline-secondary">Cerrar sesión</button></form>
    </div>
</div></section>
<?php require __DIR__ . '/footer.php'; ?>
</body></html>
