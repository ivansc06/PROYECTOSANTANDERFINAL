# Revisión con la checklist de los reels (03/12/2026)

Checklist de `docs/ESTRATEGIAS_VISUALES.md` (15 puntos), recorrida página por página con Edge (Playwright) a 1440 × 900 y 390 × 844.
Capturas en `docs/proceso/despues/reels_*` (las de antes, en `docs/proceso/antes/reels_antes_*`).
No se ha tocado el programa (`programa.php`, `css/mapa.css`, `js/mapa-programa.js`): lo rehace otro agente.

Leyenda: **cumple** (ya estaba bien) · **arreglado** (cambiado en este bloque) · **parcial** (lo que falta, explicado).

## Mediciones comunes (todas las páginas)

| Medida | Resultado |
|---|---|
| Consola | 0 errores y 0 avisos en las 6 páginas, escritorio y móvil, normal y con «reducir movimiento». |
| Peticiones externas | 0 en todas (todo sale de `127.0.0.1`). |
| fps | 60-61 medidos con `requestAnimationFrame` en las 6 páginas; escena de la portada `__escena.fps` = 60. |
| Scroll horizontal a 390 px | 0 px en las 6 páginas. |
| Letra mínima en móvil | 16 px (portada). |
| Sin JS | Todo el contenido visible, cifras con su valor final, vídeos con controles nativos (`reels_sinjs_*`). |
| Reducir movimiento | 0 animaciones en marcha, 0 elementos con opacidad 0, la capa de reels ni se activa (`reels_calma_*`). |

Contraste (calculado con los colores de la paleta, texto sobre el velo #fafaf7 o sobre azul oscuro): tinta #0e2a3b sobre #fafaf7 ≈ 14:1; azul #1f5faf ≈ 6,3:1; gris de subtítulo #33485a ≈ 9:1; blanco sobre #0e2a3b ≈ 14,5:1; amarillo #ffd100 sobre #0e2a3b ≈ 10:1; tinta sobre coral #ff6b4a ≈ 6,4:1. Todo ≥ 4,5. No se midió píxel a píxel sobre la foto de fondo (ya se midió en el bloque de fondos v2: cuerpo ≥ 10,8).

## Portada (`index.php`)

| # | Punto | Estado | Qué se ve / qué se hizo | Captura |
|---|---|---|---|---|
| 1 | 1 s | arreglado | Todo el texto entra entre 0 y 960 ms (700 ms, curva R1) y la estrella 3D ya se mueve. A los 900 ms el titular tiene opacidad 1. Sin preloader. | `reels_index_900ms_esc.png` |
| 2 | Una idea | arreglado | Fuera el párrafo del lema y la etiqueta duplicada: titular, fecha, 2 botones y el robot. | `reels_index_esc.png` |
| 3 | Titular | arreglado | Se mantiene el título oficial entero (lo pide la solicitud), pero solo «BUSINESS MATCH 2027» es grande (3 palabras) y «MATCH» va en amarillo. 100 px en escritorio, 49,6 px en móvil. | `reels_index_mov.png` |
| 4 | Texto mínimo | arreglado | El lema pasa a la franja de cifras, debajo. | `reels_index_cifras_esc.png` |
| 5 | Un acento / coral | arreglado | Amarillo = acento; coral solo en «Inscríbete como Visitante». El botón «¿Te ayudo?» del asistente era coral en todas las páginas: pasa a blanco con borde tinta. | `reels_index_esc.png` |
| 6 | Movimiento | cumple + arreglado | Estrella (flota y gira), mar con shader y ahora deriva de la escena de 12 s (R3). El robot flota cada 2,4 s. | — |
| 7 | Escala | cumple | La estrella es el elemento más grande; en las cifras, la primera va en tinta y las otras en azul. | — |
| 8 | Duraciones | arreglado | Entradas 700 ms (antes 1000), bocadillo 450 ms a 1 s, hover 220 ms con rebote, deriva 12 s, cifras 1200 ms. | — |
| 9 | Robot | arreglado | Robot nuevo común a todas las páginas (`robot-guia.php`), mismo dibujo que el del programa: «Pulsa y entra en la feria». | `reels_index_esc.png` |
| 10 | Números | arreglado | 3 cifras de los datos reales (20 empresas, 20 centros, 4 concursos) que cuentan de 0 a N en 1200 ms (easeOutExpo) al llegar: a 300 ms iban por 12/12/2, a 1600 ms 20/20/4. | `reels_index_cifras_esc.png` |
| 11 | Loop | arreglado | La deriva va y vuelve (alternate): no hay salto al repetir. | — |
| 12 | Rendimiento | cumple | Solo transform/opacity; la escena se pausa fuera de pantalla (ya lo hacía) y los loops CSS con `data-reel-loop`. | — |
| 13 | Reducir movimiento | cumple | Imagen fija y todo quieto. | `reels_calma_index_esc.png` |
| 14 | Móvil | cumple | Sin scroll horizontal, estrella visible debajo. | `reels_index_mov.png` |
| 15 | Sin red externa | cumple | 0 peticiones fuera. | — |

Cierre de la página: el contador acaba en un botón de una palabra, «Inscríbete» (nombre accesible completo «Inscríbete como visitante»). `reels_index_cierre_esc.png`. Creadores: titular «Los *creadores*» en blanco y amarillo sobre el pie oscuro (antes, tinta sobre oscuro: no se leía). `reels_index_creadores_esc.png`.

## Mercadillo (`empresas.php`)

| # | Punto | Estado | Qué se ve / qué se hizo | Captura |
|---|---|---|---|---|
| 1 | 1 s | arreglado | Titular y robot entran en 700 ms; los primeros puestos empiezan la cascada al cargar. | `reels_empresas_esc.png` |
| 2 | Una idea | arreglado | Subtítulo de 3 frases → 1 línea. | — |
| 3 | Titular | arreglado | «El *mercadillo* de empresas» (4 palabras), 84 px / 44 px, palabra en azul con barra amarilla. | `reels_empresas_mov.png` |
| 4 | Texto mínimo | arreglado | Ver 2. | — |
| 5 | Acento | cumple | Amarillo (barra del titular y botones de juguete); sin coral. | — |
| 6 | Movimiento | arreglado | Suelo de la plaza con deriva de 12 s y árboles/piscina en contra (parallax de 6 px). | `reels_mercadillo_hover_esc.png` |
| 7 | Escala | cumple | Puestos anfitriones con borde dorado; árboles grandes entre puestos. | — |
| 8 | Duraciones | arreglado | Cascada de 60 ms por puesto (retrasos medidos 0 / 0,06 / 0,12 / 0,18 s), entrada 600 ms, hover +8 px y +4 % en 220 ms con rebote (medido: `translate 0 -8px`, `scale 1.04`). | `reels_mercadillo_cascada_esc.png` |
| 9 | Robot | arreglado | «Elige un puesto y entra». | `reels_empresas_esc.png` |
| 10 | Números | — | No aplica (solo portada). | — |
| 11 | Loop | arreglado | Deriva alternate. | — |
| 12 | Rendimiento | arreglado | La entrada y el hover usan las propiedades `translate`/`scale`, que se suman al `transform` con el que la plaza coloca cada puesto (no se pisa). El mercado se pausa fuera de pantalla. | — |
| 13 | Reducir movimiento | cumple | Vista «Tarjetas», sin suelo que se mueve ni cascada. | `reels_calma_empresas_esc.png` |
| 14 | Móvil | cumple | Lista, sin scroll horizontal (0 px). | `reels_mercadillo_lista_mov.png` |
| 15 | Sin red | cumple | — | — |

Funciones que siguen bien: buscador («pilar» → 1 empresa, visible), filtro por colegio (4 empresas; las que quedan debajo aparecen al llegar con el scroll), botones Plaza/Tarjetas (`reels_mercadillo_tarjetas_esc.png`). Al filtrar no se repite la cascada (cada puesto la hace una vez).

## Centros (`centros.php` + `red-centros.php`)

| # | Punto | Estado | Qué se hizo | Captura |
|---|---|---|---|---|
| 1-4 | Gancho, idea, titular, texto | arreglado | «Centros La Salle en *España*» (5 palabras, 84/44 px). Párrafo de 3 frases → «20 centros de la red de FP. Los que participan, en el pabellón», con el 20 que cuenta. «Pabellón de *centros*» con una línea. | `reels_centros_esc.png`, `reels_centros_mov.png` |
| 5 | Acento | cumple | Amarillo en las barras y en la insignia de anfitrión. | — |
| 6, 8 | Movimiento y duraciones | arreglado | Fichas de la red y stands en cascada de 60 ms al llegar; hover de las fichas −8 px en 220 ms. | `reels_centros_pabellon_esc.png` |
| 9 | Robot | arreglado | «Elige un centro y entra» (la frase de ejemplo de R11). | `reels_centros_mov.png` |
| 12 | Rendimiento | cumple | La cascada usa `translate`, compatible con el tilt y con GSAP Flip del filtro. | — |
| 13-15 | Calma, móvil, red | cumple | Filtro en vivo («santander» → 1 stand, opacidad 1) y buscador de la red («zaragoza» → 1 centro) funcionan. | — |

## Concursos (`concursos.php`)

| # | Punto | Estado | Qué se hizo | Captura |
|---|---|---|---|---|
| 1-4 | Titular y texto | arreglado | «Zona de *concursos*», una línea de subtítulo. | `reels_concursos_esc.png` |
| 5 | Acento | cumple | Amarillo (palabra clave y subtítulo). | — |
| 6 | Movimiento | arreglado | Cada vídeo es un **móvil 9:16**: barra con la pastilla blanca del hashtag (como el reel n.º 4), póster con Ken Burns de 10 s y **subtítulo grande palabra a palabra** (160 ms por palabra) con la última en amarillo. | `reels_concursos_marco_mov.png` |
| 8 | Duraciones | arreglado | Entrada de tarjetas 600 ms en cascada, palabras 450 ms, hover del móvil 220 ms. | — |
| 9 | Robot | arreglado | «Elige un vídeo y dale al play». | `reels_concursos_esc.png` |
| 12 | Rendimiento | arreglado | El vídeo no se escala (se recortarían los controles): el movimiento va en una capa de póster aparte que desaparece al reproducir. | `reels_concursos_play_esc.png` |
| Teclado | — | arreglado | Botón real «Reproducir «…»» con foco amarillo visible al tabular; al pulsar Enter el vídeo suena y el foco pasa al `<video>`. | `reels_concursos_teclado_esc.png` |
| 13-15 | Calma, móvil, red | cumple | Pestañas por categoría siguen filtrando; si el vídeo falla sale el respaldo de siempre. | `reels_calma_concursos_esc.png` |

El título de cada vídeo se ve una sola vez (en el subtítulo grande); el `h3` queda para lectores de pantalla.

## Foros (`foros.php`) y Votación (`votar.php`)

| Punto | Estado | Qué se hizo | Captura |
|---|---|---|---|
| Titular | arreglado | «Foros de *otros años*» / «Vota por los *stands*» (o «Resultados de la *votación*»), 84/44 px. | `reels_foros_mov.png`, `reels_votar_esc.png` |
| Texto mínimo | arreglado | Subtítulos de una línea. | — |
| Escala | arreglado | En foros, el año gigante (2025) en la cabecera de cada tarjeta. | `reels_foros_mov.png` |
| Movimiento | arreglado | Tarjetas en cascada y hover −8 px/220 ms; robot que flota. | — |
| Robot | arreglado | «Así fue la feria anterior» / «Elige tu stand y vota». | — |
| Acción de una palabra | arreglado | Botón «Votar» (nombre accesible «Votar en <categoría>»). Con resultados, los votos cuentan de 0 a N. | — |
| Formularios | parcial | El formulario de voto no se ha probado enviando un voto (necesita cuenta de visitante verificada y votación abierta; en local está «pendiente»). Solo se cambió el texto del botón y el envoltorio. | — |
| Calma, móvil, red | cumple | — | `reels_votar_mov.png` |

## Lo que queda fuera o sin verificar

- **Programa**: no tocado (otro agente). El robot de las demás páginas copia su dibujo y su saludo para que sea el mismo personaje.
- **Portada, regla 1 (cámara que deriva con `Math.sin`)**: no se reescribió `escena-portada.js` como pedía el encargo; la deriva se hace moviendo el contenedor del lienzo con CSS (12 s).
- **«+» fijo de R9**: no se pone, porque las cifras son exactas (20, 20, 4) y el «+» diría que hay más.
- **Texto de los botones de la portada**: se mantienen «Inscríbete como Visitante» y «Acceder a los Stands» porque la solicitud pide conservar los botones; la acción de una palabra está en el cierre.
- **60 fps**: medidos en el PC de desarrollo (Edge, sin limitar CPU); no se ha probado en un móvil real ni en el ordenador del centro.
- Lector de pantalla real (NVDA): no probado; solo se revisaron nombres accesibles y `aria-hidden` en lo decorativo.
