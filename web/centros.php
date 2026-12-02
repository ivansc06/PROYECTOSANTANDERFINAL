<?php
require_once __DIR__ . '/lib/consultas.php';
require_once __DIR__ . '/lib/subidas.php';
$tituloPagina = 'Centros';
$busqueda = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$centros = centros_listar($busqueda);
require __DIR__ . '/header.php';
?>
<?php require __DIR__ . '/red-centros.php'; ?>
<section id="stands-feria" class="seccion directorio" aria-labelledby="titulo-stands">
  <div class="container">
    <header class="directorio-titulo">
      <h2 id="titulo-stands" tabindex="-1">Pabellón de centros</h2>
      <p>Busca un centro y entra en su stand para ver el proyecto, los vídeos y sus datos de contacto.</p>
    </header>
    <?php if ($centros && !array_filter($centros, static fn($centro) => empty($centro['ejemplo']))): ?>
      <p>Los stands visibles son de demostración. La organización confirmará los participantes de la feria.</p>
    <?php endif; ?>
    <div class="directorio-herramientas">
      <form action="centros.php#stands-feria" method="get" role="search" class="directorio-buscar">
        <label for="q">Buscar centro</label>
        <div class="input-group">
          <input class="form-control" type="search" name="q" id="q" value="<?= h($busqueda) ?>" placeholder="Nombre, siglas o descripción">
          <button class="btn btn-feria" type="submit">Buscar</button>
        </div>
      </form>
      <?php if ($centros): ?>
        <button class="btn btn-feria-borde btn-feria" id="abrir-pabellon" aria-expanded="false" aria-controls="pabellon" hidden>Ver pabellón en 3D</button>
      <?php endif; ?>
    </div>
    <div id="pabellon" hidden></div>
    <p id="aviso-pabellon" role="status"></p>
    <div class="directorio-resumen">
      <strong><?= count($centros) ?> <?= count($centros) === 1 ? 'stand' : 'stands' ?></strong>
      <?php if ($busqueda !== ''): ?><a href="centros.php#stands-feria">Quitar filtro</a><?php endif; ?>
    </div>
    <?php if (!$centros): ?><p>Prueba con otro nombre o con las siglas del centro.</p><?php endif; ?>
    <div class="stands-lista">
    <?php
    $standsPabellon = []; // lo mismo que la lista, para el pabellón 3D (js/pabellon.js)
    foreach ($centros as $centro):
        $color = preg_match('/^#[a-f0-9]{6}$/iD', $centro['stand_color'] ?? '') ? $centro['stand_color'] : '#2463a3';
        $logo = subida_url($centro['logo']) ?: emblema_ejemplo($centro);
        $id = (int) $centro['id'];
        $standsPabellon[] = [
            'id' => $id,
            'nombre' => (string) $centro['nombre'],
            'siglas' => (string) ($centro['siglas'] ?: str_pad((string) $id, 2, '0', STR_PAD_LEFT)),
            'color' => $color,
            'emblema' => $logo,
            'modelo' => centro_stand_modelo($centro),
            'url' => 'centro.php?id=' . $id,
        ];
    ?>
      <article class="stand-tarjeta" data-id="<?= $id ?>" data-tilt="3" data-color="<?= h($color) ?>" data-texto="<?= h(($centro['nombre'] ?? '') . ' ' . ($centro['siglas'] ?? '') . ' ' . ($centro['ciudad'] ?? '')) ?>">
        <div class="stand-maqueta" aria-hidden="true" style="--stand: <?= h($color) ?>">
          <div class="stand-fondo"></div>
          <div class="stand-marca"><?php if ($logo): ?><img src="<?= h($logo) ?>" alt="" loading="lazy"><?php else: ?><?= h($centro['siglas'] ?: str_pad((string) $id, 2, '0', STR_PAD_LEFT)) ?><?php endif; ?></div>
          <div class="stand-mostrador"></div>
        </div>
        <div class="stand-cuerpo">
          <?php if ($centro['ejemplo']): ?><span class="etiqueta etiqueta-aviso">EJEMPLO</span><?php endif; ?>
          <h3><?= h($centro['nombre']) ?></h3>
          <?php if ($centro['ciudad']): ?><p><?= h($centro['ciudad']) ?></p><?php endif; ?>
          <a class="stand-enlace" href="centro.php?id=<?= $id ?>">Visitar stand <span aria-hidden="true">→</span><span class="visually-hidden"> de <?= h($centro['nombre']) ?></span></a>
        </div>
      </article>
    <?php endforeach; ?>
    </div>
    <script type="application/json" id="datos-pabellon"><?= json_encode($standsPabellon, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
  </div>
</section>
<script src="vendor/gsap/Flip.min.js" defer></script>
<script type="module" src="js/pabellon.js"></script>
<script type="module" src="js/filtro-centros.js"></script>
<?php require __DIR__ . '/footer.php'; ?>
</body></html>
