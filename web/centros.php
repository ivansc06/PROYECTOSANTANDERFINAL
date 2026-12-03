<?php
require_once __DIR__ . '/lib/consultas.php';
require_once __DIR__ . '/lib/subidas.php';
$tituloPagina = 'Centros';
$busqueda = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$centros = centros_listar($busqueda);
require_once __DIR__ . '/robot-guia.php';
// Los dos anfitriones van primero (sección «Centros anfitriones»); el resto sigue en orden alfabético.
usort($centros, static fn($a, $b) => (int) centro_es_anfitrion($b) <=> (int) centro_es_anfitrion($a));
require __DIR__ . '/header.php';
?>
<?php require __DIR__ . '/red-centros.php'; ?>
<section id="stands-feria" class="seccion directorio" aria-labelledby="titulo-stands">
  <div class="container">
    <!-- data-anim: así scroll.js no anima la sección entera; las tarjetas entran en cascada (reels.js) -->
    <header class="directorio-titulo" data-anim="subir">
      <h2 id="titulo-stands" class="titular-reel" tabindex="-1">Pabellón de <em>centros</em></h2>
      <p class="reel-sub">Entra en cada stand: proyecto, vídeos y contacto.</p>
    </header>
    <div class="directorio-herramientas">
      <form action="centros.php#stands-feria" method="get" role="search" class="directorio-buscar">
        <label for="q">Buscar centro</label>
        <div class="input-group">
          <input class="form-control" type="search" name="q" id="q" value="<?= h($busqueda) ?>" placeholder="Nombre, siglas, ciudad o descripción">
          <button class="btn btn-feria" type="submit">Buscar</button>
        </div>
      </form>
      <?php if ($centros): ?>
        <button class="btn btn-feria-borde btn-feria" id="abrir-pabellon" aria-expanded="false" aria-controls="pabellon" hidden>Ver pabellón en 3D</button>
      <?php endif; ?>
    </div>
    <div id="pabellon" hidden></div>
    <p id="aviso-pabellon" role="status"></p>
    <!-- cajonera de metal (css/cajon-metal.css): frente con la placa del recuento y el tirador; dentro, los stands -->
    <div class="cajon-metal">
    <div class="cajon-frente">
      <div class="directorio-resumen cm-placa">
        <span class="cm-placa-rotulo">Pabellón</span>
        <strong><?= count($centros) ?> <?= count($centros) === 1 ? 'stand' : 'stands' ?></strong>
        <?php if ($busqueda !== ''): ?><a href="centros.php#stands-feria">Quitar filtro</a><?php endif; ?>
      </div>
      <span class="cm-tirador cm-tirador-grande" aria-hidden="true"></span>
    </div>
    <div class="cajon-interior">
    <?php if (!$centros): ?><p>Prueba con otro nombre o con las siglas del centro.</p><?php endif; ?>
    <div class="stands-lista" data-reel-cascada>
    <?php
    $standsPabellon = []; // lo mismo que la lista, para el pabellón 3D (js/pabellon.js)
    $grupoActual = '';
    foreach ($centros as $centro):
        $color = preg_match('/^#[a-f0-9]{6}$/iD', $centro['stand_color'] ?? '') ? $centro['stand_color'] : '#2463a3';
        $logo = subida_url($centro['logo']) ?: emblema_centro($centro);
        $id = (int) $centro['id'];
        $siglas = (string) ($centro['siglas'] ?: str_pad((string) $id, 2, '0', STR_PAD_LEFT));
        $anfitrion = centro_es_anfitrion($centro);
        $grupo = $anfitrion ? 'anfitriones' : 'resto';
        $foto = (string) ($centro['imagen'] ?? '');
        $foto = ($foto !== '' && preg_match('~^img/[A-Za-z0-9_./-]+$~D', $foto) && is_file(__DIR__ . '/' . $foto)) ? $foto : '';
        $web = url_http_valida((string) $centro['web']) ? (string) $centro['web'] : '';
        $standsPabellon[] = [
            'id' => $id,
            'nombre' => (string) $centro['nombre'],
            'siglas' => $siglas,
            'color' => $color,
            'emblema' => $logo,
            'modelo' => centro_stand_modelo($centro),
            'url' => 'centro.php?id=' . $id,
        ];
        if ($grupo !== $grupoActual):
            $grupoActual = $grupo;
    ?>
      <h3 class="cf-grupo" data-grupo-titulo="<?= $grupo ?>"><?= $anfitrion ? 'Centros anfitriones' : 'Resto de centros' ?></h3>
    <?php endif; ?>
      <article class="stand-tarjeta cf-tarjeta<?= $anfitrion ? ' cf-anfitrion' : '' ?>" data-id="<?= $id ?>" data-grupo="<?= $grupo ?>" data-tilt="<?= $anfitrion ? '2' : '3' ?>" data-color="<?= h($color) ?>" style="--stand: <?= h($color) ?>" data-texto="<?= h(($centro['nombre'] ?? '') . ' ' . $siglas . ' ' . ($centro['ciudad'] ?? '') . ' ' . ($centro['descripcion'] ?? '')) ?>">
        <div class="cm-frente" aria-hidden="true"><span class="cm-etiqueta"><?= h($siglas) ?></span><span class="cm-tirador"></span></div>
        <div class="cf-foto<?= $foto === '' ? ' cf-foto-vacia' : '' ?>">
          <?php if ($foto !== ''): ?><img src="<?= h($foto) ?>" alt="" loading="<?= $anfitrion ? "eager" : "lazy" ?>" decoding="async"><?php endif; ?>
          <?php if ($logo): ?><span class="cf-escudo"><img src="<?= h($logo) ?>" alt="" width="64" height="64" loading="lazy"></span><?php endif; ?>
          <?php if ($anfitrion): ?><span class="cf-insignia"><img src="img/estrella-lasalle.svg" alt="" width="22" height="22">Anfitrión</span><?php endif; ?>
        </div>
        <div class="stand-cuerpo cf-cuerpo">
          <h3><?= h($centro['nombre']) ?></h3>
          <?php if ($centro['ciudad']): ?><p class="cf-ciudad"><?= h($centro['ciudad']) ?></p><?php endif; ?>
          <?php if ($centro['descripcion']): ?><p class="cf-desc"><?= h($centro['descripcion']) ?></p><?php endif; ?>
          <div class="cf-enlaces">
            <a class="stand-enlace" href="centro.php?id=<?= $id ?>">Visitar stand <span aria-hidden="true">→</span><span class="visually-hidden"> de <?= h($centro['nombre']) ?></span></a>
            <?php if ($anfitrion && $web): ?><a class="cf-web" href="<?= h($web) ?>" target="_blank" rel="noopener noreferrer">Web oficial <span aria-hidden="true">↗</span><span class="visually-hidden"> de <?= h($centro['nombre']) ?> (se abre en otra pestaña)</span></a><?php endif; ?>
          </div>
        </div>
      </article>
    <?php endforeach; ?>
    </div>
    </div>
    </div>
    <script type="application/json" id="datos-pabellon"><?= json_encode($standsPabellon, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
  </div>
</section>
<script src="vendor/gsap/Flip.min.js" defer></script>
<script type="module" src="js/pabellon.js"></script>
<script type="module" src="js/filtro-centros.js"></script>
<?php require __DIR__ . '/footer.php'; ?>
</body></html>
