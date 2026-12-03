<?php
// Trozo de centros.php: abierto suelto daría un error fatal (y mostraría rutas), así que responde 404.
if (realpath($_SERVER["SCRIPT_FILENAME"] ?? "") === __FILE__) {
    http_response_code(404);
    exit;
}
$red = json_decode(file_get_contents(__DIR__ . '/lib/red-centros.json'), true, 512, JSON_THROW_ON_ERROR);
?>
<section class="red-educativa container" aria-labelledby="titulo-red">
  <div class="reel-cabecera">
    <div>
      <?= titulo_pagina('Centros La Salle en <em>España</em>', '', ['nivel' => 'h1', 'clase' => 'titular-reel', 'id' => 'titulo-red', 'atributos' => 'tabindex="-1"']) ?>
      <p class="reel-sub"><strong><span aria-hidden="true" data-reel-contar="<?= count($red) ?>"><?= count($red) ?></span><span class="visually-hidden"><?= count($red) ?></span> centros</strong> de la red de FP. Los que participan, <a href="#stands-feria">en el pabellón</a>.</p>
    </div>
    <?= function_exists('robot_guia') ? robot_guia('Elige un centro y entra') : '' ?>
  </div>
  <label for="buscar-red">Buscar por centro, localidad o estudios</label>
  <input id="buscar-red" class="form-control" type="search" placeholder="Por ejemplo, Zaragoza o Informática">
  <p id="total-red" role="status"><?= count($red) ?> centros</p>
  <div class="red-fichas" data-reel-cascada>
    <?php foreach ($red as $centro): ?>
      <article class="red-ficha">
        <div class="red-foto">
          <?php if (is_file(__DIR__ . '/' . $centro['img'])): ?>
          <img loading="lazy" src="<?= h($centro['img']) ?>" alt="<?= h($centro['alt'] ?? 'Imagen de ' . $centro['nombre']) ?>">
          <?php else: ?>
          <div class="red-foto-respaldo" aria-hidden="true">
            <svg viewBox="0 0 32 32" width="70" height="70"><path d="<?= h($centro['trazo']) ?>" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
          </div>
          <?php endif; ?>
          <span class="red-escudo" aria-label="Emblema de la feria: <?= h($centro['motivo']) ?>" title="<?= h($centro['motivo']) ?>">
            <svg viewBox="0 0 32 32" width="32" height="32" aria-hidden="true"><path d="<?= h($centro['trazo']) ?>" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
          </span>
        </div>
        <div class="red-datos">
          <small><?= h($centro['ciudad']) ?></small>
          <h2><?= h($centro['nombre']) ?></h2>
          <p><?= h(implode(' · ', $centro['estudios'])) ?></p>
          <a href="<?= h($centro['fuente']) ?>">Consultar oferta oficial <span aria-hidden="true">↗</span></a>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</section>
<style>
#titulo-red,#stands-feria{scroll-margin-top:6rem}.red-educativa{padding-block:3rem}.red-educativa input{max-width:34rem}.red-fichas{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,240px),1fr));gap:1.2rem}.red-ficha{border:1px solid #becad4;border-radius:1rem;background:#fff;color:#152e43;overflow:hidden}.red-foto{position:relative}.red-foto-respaldo{height:155px;display:grid;place-items:center;color:#245169;background:linear-gradient(145deg,#d9eae8,#f2f5ee)}.red-foto img{width:100%;height:155px;object-fit:cover}.red-escudo{position:absolute;right:.7rem;top:.7rem;background:#163653;color:#ffe383;padding:.35rem .45rem .7rem;clip-path:polygon(0 0,100% 0,100% 70%,50% 100%,0 70%)}.red-datos{padding:1rem}.red-datos h2{font-size:1.18rem;margin:.4rem 0}.red-datos p{font-size:.92rem}.red-datos a{color:#184979;font-weight:650}#total-red{margin:.5rem 0 1rem}
</style>
<script>
(() => {
  const campo = document.getElementById('buscar-red');
  const fichas = [...document.querySelectorAll('.red-ficha')];
  const normalizar = texto => texto.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
  campo.addEventListener('input', () => {
    const filtro = normalizar(campo.value.trim());
    let total = 0;
    for (const ficha of fichas) {
      ficha.hidden = !normalizar(ficha.innerText || ficha.textContent).includes(filtro);
      if (!ficha.hidden) total++;
    }
    document.getElementById('total-red').textContent = total === 0 ? 'Sin coincidencias. Prueba otra localidad o ciclo.' : total + (total === 1 ? ' centro' : ' centros');
  });
})();
</script>
