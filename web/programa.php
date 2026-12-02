<?php
require_once __DIR__ . '/lib/agenda.php';
$tituloPagina = 'Programa';
$bloques = agenda_bloques();
require __DIR__ . '/header.php';
?>
<section class="seccion">
  <div class="container">
    <h1 class="titulo-seccion">Programa de la feria</h1>
    <p>Horario peninsular. Los bloques marcados como <strong>EJEMPLO</strong> son provisionales.</p>
    <div class="d-flex flex-wrap gap-3 align-items-center mb-4">
      <a class="btn btn-feria" href="programa-ics.php" download>Descargar agenda completa (.ics)</a>
      <?php if ($enlaceProgramaOficial && url_http_valida($enlaceProgramaOficial)): ?>
        <a href="<?= h($enlaceProgramaOficial) ?>">Ver programa oficial</a>
      <?php else: ?><span>Programa oficial · PENDIENTE</span><?php endif; ?>
      <a href="foros.php">Foros de otros años</a>
    </div>
    <?php require __DIR__ . '/lib/mapa-programa.php'; ?>
    <div class="programa-scroll" tabindex="0" role="region" aria-label="Agenda con desplazamiento horizontal">
      <div class="programa">
      <?php foreach ($bloques as $i => $b):
          $ini = agenda_fecha($b, 'hora');
          $fin = agenda_fecha($b, 'hora_fin');
          $titulo = agenda_titulo($b);
          $utc = new DateTimeZone('UTC');
          $google = 'https://calendar.google.com/calendar/render?' . http_build_query([
              'action' => 'TEMPLATE', 'text' => $titulo . ' · ' . TITULO,
              'dates' => $ini->setTimezone($utc)->format('Ymd\THis\Z') . '/' . $fin->setTimezone($utc)->format('Ymd\THis\Z'),
          ]);
          $outlook = 'https://outlook.live.com/calendar/0/deeplink/compose?' . http_build_query([
              'rru' => 'addevent', 'subject' => $titulo . ' · ' . TITULO,
              'startdt' => $ini->format(DATE_ATOM), 'enddt' => $fin->format(DATE_ATOM),
          ]);
      ?>
        <article id="parada-<?= $i + 1 ?>" tabindex="-1" class="programa-paso" data-inicio="<?= $ini->getTimestamp() * 1000 ?>" data-fin="<?= $fin->getTimestamp() * 1000 ?>">
          <div class="programa-punto"><?= $i + 1 ?></div>
          <time class="programa-hora" datetime="<?= h($ini->format(DATE_ATOM)) ?>"><?= $ini->format('d/m/Y · H:i') ?><?= $b['hora_fin'] ? ' – ' . h($b['hora_fin']) : '' ?></time>
          <span class="programa-bloque"><?= h($b['bloque']) ?></span>
          <strong class="programa-titulo"><?= h($titulo) ?></strong>
          <span class="estado estado-proximamente" data-estado>Próximamente</span>
          <?php if ($b['centro_id']): ?><a href="centro.php?id=<?= (int) $b['centro_id'] ?>"><?= h($b['centro_nombre']) ?></a><?php endif; ?>
          <?php if (url_http_valida((string) $b['enlace_externo'])): ?><a href="<?= h($b['enlace_externo']) ?>">Programa de la actividad</a><?php endif; ?>
          <?php if (url_http_valida((string) $b['enlace_meet'])): ?>
            <a class="programa-sala" href="<?= h($b['enlace_meet']) ?>">Entrar a la sala</a>
          <?php else: ?><span class="programa-sala programa-sala-pendiente">Sala · PENDIENTE</span><?php endif; ?>
          <div class="programa-agenda">
            <a class="btn-agenda" href="programa-ics.php?id=<?= (int) $b['id'] ?>" download>Añadir a mi agenda</a>
            <a href="<?= h($google) ?>" target="_blank" rel="noopener">Google Calendar</a>
            <a href="<?= h($outlook) ?>" target="_blank" rel="noopener">Outlook</a>
          </div>
        </article>
      <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>
<?php require __DIR__ . '/footer.php'; ?>
<script>
function actualizarAgenda() {
    const ahora = Date.now();
    document.querySelectorAll(".programa-paso").forEach(paso => {
        const estado = paso.querySelector("[data-estado]");
        const terminado = ahora >= Number(paso.dataset.fin);
        const activo = ahora >= Number(paso.dataset.inicio);
        estado.textContent = terminado ? "Finalizada" : activo ? "En emisión" : "Próximamente";
        estado.className = "estado estado-" + (terminado ? "finalizada" : activo ? "emision" : "proximamente");
    });
}
actualizarAgenda();
setInterval(actualizarAgenda, 30000);
</script>
</body></html>
