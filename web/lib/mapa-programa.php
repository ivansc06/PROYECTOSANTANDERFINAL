<?php
// Coordenadas y recorrido comparten unidades para que el robot siga la ruta dibujada.
$ancho = max(740, count($bloques) * 145);
$puntos = [];
foreach ($bloques as $i => $bloque) {
    $puntos[] = [70 + 145 * $i, [122, 76, 138, 98, 68, 128][$i % 6]];
}
?>
<style>
.carta-ruta {color:#eefaff;background:#102e48;border-radius:20px;overflow:hidden;margin:1.75rem 0;box-shadow:0 12px 30px #153b781d}
.carta-ruta header,.ruta-mandos {padding:1rem clamp(1rem,3vw,2rem);display:flex;align-items:center;gap:.7rem;flex-wrap:wrap}
.carta-ruta header {justify-content:space-between;border-bottom:1px solid #87c4cc66}
.carta-ruta h2 {margin:0;color:white;font-size:1.35rem}
.carta-ruta header small {color:#a6e2de}
.ruta-pantalla {overflow-x:auto;background:radial-gradient(ellipse at 70% 80%,#206568 0,transparent 58%),#133954}
.ruta-pantalla svg {width:100%;min-width:570px;height:auto;display:block}
.ruta-mandos button,.ruta-mandos a {border-radius:1.5rem;border:1px solid #bee3e5;padding:.4rem .9rem;background:#193f57;color:white;text-decoration:none}
.ruta-mandos button:first-child {background:#ffe27b;color:#142c40;border-color:#ffe27b}
.ruta-mandos :focus-visible,.ruta-estacion:focus circle {outline:3px solid #ffe27b;outline-offset:3px}
.ruta-estacion {cursor:pointer}
.ruta-estacion circle {fill:#173d53;stroke:#a8e7e1;stroke-width:2}
.ruta-estacion[aria-current=true] circle {fill:#ffdf72;stroke:white}
.ruta-estacion[aria-current=true] .ruta-num {fill:#12374a}
.carta-ruta output {display:block;padding:0 clamp(1rem,3vw,2rem) 1rem;color:#fff4c4}
</style>
<section class="carta-ruta" aria-label="Mapa del programa">
<header><h2>Carta de navegación</h2><small>Ruta de la feria · <?= count($puntos) ?> escalas</small></header>
<div class="ruta-pantalla">
<svg id="carta" viewBox="0 0 <?= $ancho ?> 202" aria-label="Ruta interactiva de las actividades">
<defs><pattern id="reticula" width="32" height="32" patternUnits="userSpaceOnUse"><path d="M32 0H0V32" fill="none" stroke="#92d9ce" stroke-opacity=".23"/></pattern></defs>
<rect width="<?= $ancho ?>" height="202" fill="url(#reticula)"/>
<g fill="none" stroke="#93d8ca" stroke-opacity=".45"><path d="M0 70Q55 62 77 40T201 0 M0 81Q66 72 88 49T230 0 M0 92Q77 82 99 58T259 0"/><circle cx="<?= $ancho-44 ?>" cy="30" r="15"/><path d="M<?= $ancho-44 ?> 9v42m-21-21h42"/></g>
<polyline id="itinerario" points="<?= implode(' ', array_map(fn($p) => implode(',', $p), $puntos)) ?>" fill="none" stroke="#ffdf72" stroke-width="3" stroke-dasharray="7 5"/>
<?php foreach ($bloques as $i => $b): [$x,$y]=$puntos[$i]; ?>
<a class="ruta-estacion" href="#parada-<?= $i+1 ?>" aria-label="<?= h($b['hora'].' · '.$b['titulo']) ?>" data-titulo="<?= h($b['titulo']) ?>" data-hora="<?= h(substr($b['hora'],0,5)) ?>" data-x="<?= $x ?>" data-y="<?= $y ?>">
<circle cx="<?= $x ?>" cy="<?= $y ?>" r="16"/><g text-anchor="middle" fill="#fff" font-family="system-ui" font-weight="700"><text class="ruta-num" x="<?= $x ?>" y="<?= $y+5 ?>"><?= $i+1 ?></text><text x="<?= $x ?>" y="<?= $y+37 ?>" font-size="15"><?= h(substr($b['hora'],0,5)) ?></text></g></a>
<?php endforeach; ?>
<g id="robot-guia" pointer-events="none" aria-hidden="true" visibility="hidden"><g transform="translate(0,-29)" stroke="#0c2536" stroke-width="2"><path d="M0 -7v-7" stroke="#ffdb64"/><circle cy="-15" r="3" fill="#ffdb64"/><rect x="-12" y="-8" width="24" height="16" rx="5" fill="#c6ffef"/><circle cx="-5" cy="-1" r="2"/><circle cx="5" cy="-1" r="2"/></g></g>
</svg></div>
<div class="ruta-mandos" hidden><button type="button" id="piloto">Iniciar robot</button><button type="button" id="panorama">Ver mapa completo</button><a id="detalle-ruta" href="#parada-1">Ver ficha de la escala</a></div>
<output id="lectura-ruta" aria-live="polite">Selecciona una escala para acercarte.</output>
</section>
<script>
(() => {
    const mapa = document.getElementById('carta');
    const estaciones = Array.from(mapa.querySelectorAll('.ruta-estacion'));
    if (!estaciones.length) return;
    const recorrido = document.getElementById('itinerario');
    const robot = document.getElementById('robot-guia');
    const boton = document.getElementById('piloto');
    const lectura = document.getElementById('lectura-ruta');
    const detalle = document.getElementById('detalle-ruta');
    const marco = mapa.viewBox.baseVal.width;
    const reducir = matchMedia('(prefers-reduced-motion: reduce)');
    const distancias = [0];
    for (let i=1; i<estaciones.length; i++) {
        const a=estaciones[i-1].dataset, b=estaciones[i].dataset;
        distancias.push(distancias[i-1]+Math.hypot(b.x-a.x,b.y-a.y));
    }
    let animacion=0, posicion=0, seleccion=-1;
    boton.parentElement.hidden=false;
    function elegir(i) {
        estaciones.forEach((e,j)=>e.setAttribute('aria-current',String(i===j)));
        seleccion=i;
        const e=estaciones[i];
        lectura.textContent=e.dataset.hora+' · '+e.dataset.titulo;
        detalle.href=e.getAttribute('href');
    }
    function mover() {
        const punto=recorrido.getPointAtLength(posicion);
        robot.setAttribute('transform','translate('+punto.x+' '+punto.y+')');
        robot.setAttribute('visibility','visible');
    }
    function parar() {
        cancelAnimationFrame(animacion);
        animacion=0;
        boton.textContent='Iniciar robot';
    }
    function panorama() {
        mapa.setAttribute('viewBox','0 0 '+marco+' 202');
        mapa.style.minWidth='';
    }
    estaciones.forEach((e,i)=>e.addEventListener('click',evento=>{
        evento.preventDefault();
        parar(); elegir(i); posicion=distancias[i]; mover();
        const ancho=Math.min(300,marco);
        const x=Math.max(0,Math.min(marco-ancho,Number(e.dataset.x)-ancho/2));
        mapa.style.minWidth='0';
        mapa.setAttribute('viewBox',x+' '+Math.max(0,Number(e.dataset.y)-65)+' '+ancho+' 130');
    }));
    document.getElementById('panorama').addEventListener('click',()=>{parar();panorama();});
    boton.addEventListener('click',()=>{
        if(animacion){parar();return;}
        panorama();
        const fin=distancias[distancias.length-1];
        if(posicion>=fin) posicion=0;
        const inicio=performance.now(), desde=posicion;
        boton.textContent='Pausar robot';
        function avanzar(t) {
            posicion=Math.min(fin,desde+(t-inicio)*0.065);
            let i=0;
            while(i+1<distancias.length && posicion>=distancias[i+1]) i++;
            if(i!==seleccion) elegir(i);
            if(reducir.matches) {
                const p=estaciones[i].dataset;
                robot.setAttribute('transform','translate('+p.x+' '+p.y+')');
                robot.setAttribute('visibility','visible');
            } else mover();
            if(posicion>=fin){parar();return;}
            animacion=requestAnimationFrame(avanzar);
        }
        animacion=requestAnimationFrame(avanzar);
    });
})();
</script>
