<?php
// Programa de la feria.
// El contenido real es la LISTA (funciona sin JS, sin WebGL, en el móvil y con lector de pantalla).
// Encima va el «viaje por el sol»: una estrella 3D (three.js) con la ruta de los actos y el robot guía
// con traje térmico. Va oculto y lo activan js/mapa-programa.js + js/programa-sol.js.
require_once __DIR__ . '/lib/agenda.php';
$tituloPagina = 'Programa';
$bloques = agenda_bloques();

// Icono de cada acto según su bloque o título (SVG propios, más abajo en el «sprite»)
function pm_icono(array $b, int $i): string
{
    $texto = $b['bloque'] . ' ' . $b['titulo'];
    $texto = function_exists('mb_strtolower') ? mb_strtolower($texto, 'UTF-8') : strtolower($texto);
    $reglas = [
        'trofeo' => ['clausura', 'premio'],
        'mesa' => ['mesa', 'debate'],
        'red' => ['network', 'contacto', 'encuentro', 'stand'],
        'herramientas' => ['taller', 'habilidad'],
        'vitrina' => ['demostra', 'muestra', 'proyecto', 'exposici'],
        'micro' => ['conferencia', 'bienvenida', 'apertura', 'charla', 'ponencia', 'pitch', 'concurso'],
    ];
    foreach ($reglas as $icono => $claves) {
        foreach ($claves as $clave) {
            if (str_contains($texto, $clave)) return $icono;
        }
    }
    return ['micro', 'mesa', 'vitrina', 'red', 'herramientas', 'trofeo'][$i % 6];
}

$textoEstado = ['proximamente' => 'Programado', 'emision' => 'En emisión', 'finalizada' => 'Finalizada'];
$meses = [1 => 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
$dias = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];
$utc = new DateTimeZone('UTC');
$ahoraMs = time() * 1000;
$hayProvisionales = false;

// los actos van siempre por hora (la ruta del sol los recorre en ese orden)
usort($bloques, fn($a, $b) => [$a['dia'], $a['hora'], $a['id']] <=> [$b['dia'], $b['hora'], $b['id']]);
$n = count($bloques);

// Datos de cada acto, compartidos por la lista y por la escena
$actos = [];
foreach ($bloques as $i => $b) {
    $ini = agenda_fecha($b, 'hora');
    $fin = agenda_fecha($b, 'hora_fin');
    // sin hora de fin el estado usa 1 h estimada; la agenda .ics no cambia
    $finEstado = $b['hora_fin'] ? $fin : $ini->modify('+60 minutes');
    $iniMs = $ini->getTimestamp() * 1000;
    $finMs = $finEstado->getTimestamp() * 1000;
    $estado = $ahoraMs >= $finMs ? 'finalizada' : ($ahoraMs >= $iniMs ? 'emision' : 'proximamente');
    $confirmado = ($b['estado_confirmacion'] ?? '') === 'confirmado';
    if (!$confirmado) $hayProvisionales = true;
    $tituloAgenda = agenda_titulo($b) . ' · ' . TITULO;
    $sala = (string) ($b['enlace_meet'] ?? '');
    $actos[] = [
        'n' => $i + 1,
        'b' => $b,
        'ini' => $ini,
        'iniMs' => $iniMs,
        'finMs' => $finMs,
        'hora' => $ini->format('H:i'),
        'horaFin' => $b['hora_fin'] ? $fin->format('H:i') : '',
        'estado' => $estado,
        'confirmado' => $confirmado,
        'icono' => pm_icono($b, $i),
        'sala' => url_http_valida($sala) ? $sala : '',
        'salaTipo' => str_contains(strtolower($sala), 'teams') ? 'Teams' : 'Meet',
        'google' => 'https://calendar.google.com/calendar/render?' . http_build_query([
            'action' => 'TEMPLATE', 'text' => $tituloAgenda,
            'dates' => $ini->setTimezone($utc)->format('Ymd\THis\Z') . '/' . $fin->setTimezone($utc)->format('Ymd\THis\Z'),
            'details' => (string) ($b['descripcion'] ?? ''),
            'location' => (string) ($b['sala_nombre'] ?? ''),
        ]),
        'outlook' => 'https://outlook.live.com/calendar/0/deeplink/compose?' . http_build_query([
            'rru' => 'addevent', 'subject' => $tituloAgenda,
            'startdt' => $ini->format(DATE_ATOM), 'enddt' => $fin->format(DATE_ATOM),
            'body' => (string) ($b['descripcion'] ?? ''),
            'location' => (string) ($b['sala_nombre'] ?? ''),
        ]),
    ];
}
$fechaTexto = '';
if ($actos) {
    $f = $actos[0]['ini'];
    $fechaTexto = ucfirst($dias[(int) $f->format('w')]) . ' ' . $f->format('j') . ' de ' . $meses[(int) $f->format('n')] . ' de ' . $f->format('Y');
}

require __DIR__ . '/header.php';
?>
<!-- iconos propios del programa (sin CDN): micro, mesa redonda, vitrina, red, herramientas y trofeo -->
<svg class="pm-sprite" width="0" height="0" aria-hidden="true" focusable="false">
  <defs>
    <symbol id="pm-i-micro" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="2.5" width="6" height="11.5" rx="3"/><path d="M5.5 11a6.5 6.5 0 0 0 13 0"/><path d="M12 17.5V21M8.5 21h7"/><path d="M9 6.5h2M9 9.5h2"/></g></symbol>
    <symbol id="pm-i-mesa" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><ellipse cx="12" cy="14" rx="5.5" ry="3"/><circle cx="12" cy="5" r="2"/><circle cx="3.8" cy="11" r="1.8"/><circle cx="20.2" cy="11" r="1.8"/><path d="M12 17v3.5M8 21h8"/><path d="M6 19.5l-1.5 1.5M18 19.5l1.5 1.5"/></g></symbol>
    <symbol id="pm-i-vitrina" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3.5" y="3" width="17" height="12.5" rx="1.5"/><path d="M2.5 15.5h19v5h-19z"/><path d="M12 6l3 1.7v3.4L12 12.8 9 11.1V7.7z"/><path d="M12 9.4v3.4M9 7.7l3 1.7 3-1.7"/><path d="M17.5 5.5l1.2 1.2"/></g></symbol>
    <symbol id="pm-i-red" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="2.6"/><circle cx="12" cy="3.6" r="1.8"/><circle cx="4" cy="18.5" r="1.8"/><circle cx="20" cy="18.5" r="1.8"/><circle cx="3.8" cy="7" r="1.4"/><circle cx="20.2" cy="7" r="1.4"/><path d="M12 5.4v4M10 13.6l-4.6 3.7M14 13.6l4.6 3.7M5.2 7.6l4.6 3M18.8 7.6l-4.6 3M5.8 18.5h12.4"/></g></symbol>
    <symbol id="pm-i-herramientas" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14.5 3.6a4.3 4.3 0 0 0-4.6 5.9L3.6 15.8a1.9 1.9 0 0 0 2.7 2.7l6.3-6.3a4.3 4.3 0 0 0 5.9-4.6l-2.6 2.6-2.4-.5-.5-2.4z"/><path d="M14.5 15.5l4.8 4.8a1.4 1.4 0 0 0 2-2l-4.8-4.8"/><path d="M13.2 14.2l1.3 1.3"/></g></symbol>
    <symbol id="pm-i-trofeo" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M7.5 3.5h9v5.5a4.5 4.5 0 0 1-9 0z"/><path d="M7.5 5.5H4.5a3.2 3.2 0 0 0 3.6 4.4M16.5 5.5h3a3.2 3.2 0 0 1-3.6 4.4"/><path d="M12 13.5v3.5M8.5 21h7M9.5 17h5l.8 4H8.7z"/><path d="M12 6l.7 1.4 1.5.2-1.1 1 .3 1.5-1.4-.7-1.4.7.3-1.5-1.1-1 1.5-.2z" fill="currentColor" stroke-width="1"/></g></symbol>
    <symbol id="pm-i-lugar" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s-6.5-5.6-6.5-11a6.5 6.5 0 0 1 13 0c0 5.4-6.5 11-6.5 11z"/><circle cx="12" cy="10" r="2.4"/></g></symbol>
    <symbol id="pm-i-play" viewBox="0 0 24 24"><path d="M8 5.5v13l10.5-6.5z" fill="currentColor"/></symbol>
    <symbol id="pm-i-pausa" viewBox="0 0 24 24"><path d="M7 5h3.5v14H7zM13.5 5H17v14h-3.5z" fill="currentColor"/></symbol>
    <symbol id="pm-i-siguiente" viewBox="0 0 24 24"><path d="M5.5 5.5v13l9-6.5zM16 5.5h2.5v13H16z" fill="currentColor"/></symbol>
    <symbol id="pm-i-detener" viewBox="0 0 24 24"><rect x="6" y="6" width="12" height="12" rx="2" fill="currentColor"/></symbol>
    <symbol id="pm-i-mas" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></symbol>
    <symbol id="pm-i-menos" viewBox="0 0 24 24"><path d="M5 12h14" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></symbol>
    <symbol id="pm-i-centrar" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 9V4h5M15 4h5v5M20 15v5h-5M9 20H4v-5"/><circle cx="12" cy="12" r="2.2"/></g></symbol>
  </defs>
</svg>

<section class="seccion pm" data-programa>
  <div class="container">
    <?= titulo_pagina('Programa de la feria', '', ['nivel' => 'h1', 'clase' => 'titulo-seccion', 'atributos' => 'data-anim="subir"']) ?>
    <p class="pm-intro"><?= h($fechaTexto) ?> · horario peninsular. <span class="pm-intro-sol" hidden>El robot guía recorre los <?= $n ?> actos sobre la estrella: pulsa una parada para ver su sala y añadirla a tu agenda.</span></p>

    <?php if ($hayProvisionales): ?>
    <div class="pm-aviso-provisional" role="note">
      <strong>Programa provisional.</strong>
      Horas, títulos y salas están pendientes de confirmar por la organización. Los actos marcados como <span class="pm-etiqueta-ejemplo">EJEMPLO</span> son de muestra.
    </div>
    <?php endif; ?>

    <div class="pm-acciones">
      <a class="btn btn-feria" href="programa-ics.php" download>Descargar agenda completa (.ics)</a>
      <?php if ($enlaceProgramaOficial && url_http_valida($enlaceProgramaOficial)): ?>
        <a class="pm-enlace" href="<?= h($enlaceProgramaOficial) ?>" target="_blank" rel="noopener">Ver programa oficial</a>
      <?php endif; ?>
      <a class="pm-enlace" href="#pm-lista-titulo">Ver la lista de actos</a>
      <a class="pm-enlace" href="foros.php">Foros de otros años</a>
    </div>
  </div>

  <?php if ($actos): ?>
  <!-- ================= VIAJE POR EL SOL (mejora con JS + WebGL) ================= -->
  <section class="pm-sol" aria-labelledby="pm-sol-titulo" hidden>
    <h2 id="pm-sol-titulo" class="visually-hidden">Viaje por la estrella del programa</h2>
    <div class="pm-sol-escena" data-sol-escena data-lenis-prevent>
      <!-- el canvas de three.js se añade aquí; mientras carga se ve un sol dibujado con CSS -->
      <div class="pm-sol-visor" tabindex="0" role="region" aria-roledescription="globo 3D"
           aria-label="Estrella con la ruta de los <?= $n ?> actos" aria-describedby="pm-ayuda"></div>

      <div class="pm-sol-cartela" aria-hidden="true">
        <p class="pm-sol-cartela-mini">Ruta del sol · Business Match 2027</p>
        <p class="pm-sol-cartela-dato"><span><?= $n ?></span> paradas · <?= h($actos[0]['ini']->format('j')) ?> feb</p>
      </div>

      <!-- rótulos de las paradas: botones HTML que siguen a cada torre 3D -->
      <ol class="pm-rotulos" aria-label="Paradas de la ruta">
      <?php foreach ($actos as $i => $a):
          $etiqueta = 'Parada ' . $a['n'] . ' de ' . $n . ': ' . $a['hora'] . ', ' . $a['b']['titulo'];
      ?>
        <li>
          <button type="button" class="pm-rotulo" data-indice="<?= $i ?>" data-estado="<?= $a['estado'] ?>"
                  data-inicio="<?= $a['iniMs'] ?>" data-fin="<?= $a['finMs'] ?>" data-etiqueta="<?= h($etiqueta) ?>"
                  aria-label="<?= h($etiqueta . '. ' . $textoEstado[$a['estado']]) ?>" aria-pressed="false">
            <span class="pm-rotulo-num" aria-hidden="true"><?= $a['n'] ?></span>
            <span class="pm-rotulo-texto" aria-hidden="true">
              <span class="pm-rotulo-hora"><svg><use href="#pm-i-<?= $a['icono'] ?>"/></svg><?= h($a['hora']) ?></span>
              <span class="pm-rotulo-titulo"><?= h($a['b']['titulo']) ?></span>
            </span>
          </button>
        </li>
      <?php endforeach; ?>
      </ol>

      <p class="pm-bocadillo" aria-hidden="true">Sigue la ruta de los actos</p>

      <div class="pm-sol-mandos">
        <div class="pm-tour">
          <button type="button" class="pm-btn pm-btn-tour" id="pm-tour-iniciar"><svg aria-hidden="true"><use href="#pm-i-play"/></svg><span>Iniciar viaje</span></button>
          <div class="pm-tour-mandos" role="group" aria-label="Control del viaje" hidden>
            <button type="button" class="pm-btn pm-btn-oscuro" id="pm-tour-pausa" aria-pressed="false"><svg aria-hidden="true"><use href="#pm-i-pausa"/></svg><span>Pausa</span></button>
            <button type="button" class="pm-btn pm-btn-oscuro" id="pm-tour-siguiente"><svg aria-hidden="true"><use href="#pm-i-siguiente"/></svg>Siguiente</button>
            <button type="button" class="pm-btn pm-btn-oscuro" id="pm-tour-detener"><svg aria-hidden="true"><use href="#pm-i-detener"/></svg>Detener</button>
          </div>
        </div>
        <div class="pm-zoom" role="group" aria-label="Zoom de la estrella">
          <button type="button" class="pm-btn pm-btn-oscuro pm-btn-icono" id="pm-alejar" aria-label="Alejar" title="Alejar (−)"><svg aria-hidden="true"><use href="#pm-i-menos"/></svg></button>
          <button type="button" class="pm-btn pm-btn-oscuro pm-btn-icono" id="pm-acercar" aria-label="Acercar" title="Acercar (+)"><svg aria-hidden="true"><use href="#pm-i-mas"/></svg></button>
          <button type="button" class="pm-btn pm-btn-oscuro pm-btn-icono" id="pm-reiniciar" aria-label="Ver la estrella entera" title="Estrella entera (0)"><svg aria-hidden="true"><use href="#pm-i-centrar"/></svg></button>
        </div>
      </div>

      <p class="pm-sol-aviso" aria-hidden="true">Pulsa la estrella o usa <kbd>Ctrl</kbd> + rueda para acercar</p>

      <!-- panel del acto (se rellena con la ficha de la lista) -->
      <aside class="pm-panel" id="pm-panel" tabindex="-1" aria-labelledby="pm-panel-titulo" hidden>
        <div class="pm-panel-cabecera">
          <p class="pm-panel-paso" id="pm-panel-titulo">Parada</p>
          <button type="button" class="pm-panel-cerrar" aria-label="Cerrar la ficha">×</button>
        </div>
        <div class="pm-panel-progreso" hidden><span></span></div>
        <div class="pm-panel-cuerpo"></div>
        <div class="pm-panel-nav">
          <button type="button" class="pm-btn pm-btn-claro" data-ir="-1">← Anterior</button>
          <button type="button" class="pm-btn pm-btn-claro" data-ir="1">Siguiente →</button>
        </div>
      </aside>
    </div>

    <div class="container pm-pie-mapa">
      <ul class="pm-leyenda" aria-label="Leyenda">
        <li><span class="pm-punto pm-punto--proximamente"></span>Programado</li>
        <li><span class="pm-punto pm-punto--emision"></span>En emisión</li>
        <li><span class="pm-punto pm-punto--finalizada"></span>Finalizada</li>
      </ul>
      <p id="pm-ayuda" class="pm-ayuda">Arrastra para girar la estrella · rueda (tras pulsarla) o pellizco para acercar · con la estrella seleccionada: flechas, <kbd>+</kbd>, <kbd>−</kbd> y <kbd>0</kbd> · <kbd>Tab</kbd> recorre las paradas.</p>
    </div>
    <p class="visually-hidden" id="pm-anuncio" aria-live="polite"></p>
  </section>
  <?php endif; ?>

  <!-- ================= LISTA (contenido real) ================= -->
  <div class="container">
    <section class="pm-linea" aria-labelledby="pm-lista-titulo">
      <h2 id="pm-lista-titulo" class="pm-lista-titulo">Línea temporal</h2>
      <?php if (!$actos): ?>
        <p>El programa de la jornada se publica en esta página.</p>
      <?php endif; ?>
      <ol class="pm-lista">
      <?php foreach ($actos as $i => $a): $b = $a['b']; ?>
        <li class="pm-acto" id="parada-<?= $a['n'] ?>" tabindex="-1" data-indice="<?= $i ?>"
            data-inicio="<?= $a['iniMs'] ?>" data-fin="<?= $a['finMs'] ?>">
          <span class="pm-acto-icono" aria-hidden="true"><svg><use href="#pm-i-<?= $a['icono'] ?>"/></svg></span>
          <div class="pm-acto-cuerpo">
            <p class="pm-acto-meta"><span class="pm-acto-num">Parada <?= $a['n'] ?></span> · <span><?= h($b['bloque']) ?></span></p>
            <h3 class="pm-acto-titulo">
              <?php if (!$a['confirmado']): ?><span class="pm-etiqueta-ejemplo">EJEMPLO</span><span class="visually-hidden">: </span><?php endif; ?>
              <?= h($b['titulo']) ?>
            </h3>
            <p class="pm-acto-hora">
              <time datetime="<?= h($a['ini']->format(DATE_ATOM)) ?>"><?= $a['ini']->format('d/m/Y') ?> · <?= h($a['hora']) ?><?= $a['horaFin'] ? ' – ' . h($a['horaFin']) : '' ?></time>
              <span class="estado estado-<?= $a['estado'] ?>" data-estado><?= $textoEstado[$a['estado']] ?></span>
            </p>
            <?php if (!empty($b['descripcion'])): ?><p class="pm-acto-desc"><?= h($b['descripcion']) ?></p><?php endif; ?>
            <?php if (!empty($b['centro_id']) || url_http_valida((string) ($b['enlace_externo'] ?? ''))): ?>
            <p class="pm-acto-extra">
              <?php if (!empty($b['centro_id'])): ?><a href="centro.php?id=<?= (int) $b['centro_id'] ?>"><?= h($b['centro_nombre']) ?></a><?php endif; ?>
              <?php if (url_http_valida((string) ($b['enlace_externo'] ?? ''))): ?><a href="<?= h($b['enlace_externo']) ?>" target="_blank" rel="noopener">Programa de la actividad</a><?php endif; ?>
            </p>
            <?php endif; ?>
            <div class="pm-acto-acciones">
              <?php if ($a['sala']): ?>
                <a class="pm-sala" href="<?= h($a['sala']) ?>" target="_blank" rel="noopener">Entrar a la sala (<?= $a['salaTipo'] ?>)</a>
              <?php elseif (!empty($b['sala_nombre'])): ?>
                <span class="pm-sala pm-sala--lugar"><svg aria-hidden="true"><use href="#pm-i-lugar"/></svg><span class="visually-hidden">Sala: </span><?= h($b['sala_nombre']) ?></span>
              <?php endif; ?>
              <a class="pm-agenda" href="programa-ics.php?id=<?= (int) $b['id'] ?>" download>Añadir a mi agenda (.ics)</a>
              <span class="pm-agenda-otros">
                <a href="<?= h($a['google']) ?>" target="_blank" rel="noopener">Google Calendar</a>
                <a href="<?= h($a['outlook']) ?>" target="_blank" rel="noopener">Outlook</a>
              </span>
            </div>
          </div>
        </li>
      <?php endforeach; ?>
      </ol>
    </section>
  </div>
</section>
<?php require __DIR__ . '/footer.php'; ?>
<script type="module" src="<?= $raizWeb ?>js/mapa-programa.js"></script>
</body></html>
