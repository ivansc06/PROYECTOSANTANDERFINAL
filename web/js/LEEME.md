# js/ · capa «Cantábrico 3D»

Un archivo por función, como módulos ES. Se cargan al final de cada página (`footer.php`):
GSAP y ScrollTrigger con `<script defer>` (quedan en `window.gsap`) y después `js/main.js` como módulo.
El `importmap` del `<head>` (`header.php`) da nombres cortos a las librerías locales de `vendor/`:
`three`, `three/addons/…` y `lenis`. No hay nada en CDN: funciona sin internet.

| Archivo | Qué hace |
|---|---|
| `main.js` | Arranca todo. Si una parte falla, las demás siguen. La escena 3D se carga la última, cuando la página ya está pintada. |
| `preferencias.js` | `menosMovimiento()`, `punteroFino()`, `esMovil()`, `hayWebGL()`. |
| `cursor.js` | Cursor con la estrella, aro que sigue y estela. Solo con ratón y sin «reducir movimiento»; al pulsar Tab vuelve el cursor normal. |
| `scroll.js` | Lenis (scroll suave) + ScrollTrigger: entradas, números que cuentan, parallax y el contador de la portada. |
| `transiciones.js` | Transiciones entre páginas. Con View Transitions lo hace el CSS; si no, fundido de salida. |
| `tilt.js` | Inclinación 3D y brillo en tarjetas. |
| `magnetico.js` | Botones que se acercan un poco al ratón. |
| `escena-portada.js` | Portada 3D (three.js): estrella extruida de `img/estrella-lasalle.svg` sobre un mar con shader. |
| `pabellon.js` | Pabellón 3D de `centros.php` (botón «Ver pabellón en 3D», solo escritorio/tableta con WebGL). Lee el JSON `#datos-pabellon` (id, nombre, siglas, color, emblema, modelo, url). Modelos `clasico`, `arco`, `mirador` (`stand_modelo`). Piezas en InstancedMesh y emblemas en un atlas; pinta solo cuando algo cambia y lo libera todo al cerrar. Tab recorre los stands con enlaces ocultos; el filtro en vivo apaga los stands que no coinciden. |

Estilos de todo esto: `css/3d.css` (va después de `hola.css`).

## Contrato: atributos para usar en las páginas

| Atributo | Efecto |
|---|---|
| `data-anim="subir"` | Entra subiendo y apareciendo al llegar con el scroll. |
| `data-anim="aparecer"` | Solo aparece (fundido). |
| `data-anim="escala"` | Aparece creciendo un poco. |
| `data-anim="izquierda"` / `"derecha"` | Entra desde ese lado. |
| `data-anim="grupo"` | En un contenedor: sus hijos directos entran uno detrás de otro (para rejillas y listas). |
| `data-anim="contar"` | El número del texto cuenta desde 0: `<span data-anim="contar">+150</span> empresas`. Respeta lo que va delante y detrás; `data-anim-hasta="150"` si el número no está en el texto. |
| `data-anim-retraso="0.2"` | Retraso en segundos (con cualquier `data-anim`). |
| `data-parallax="0.2"` | Se mueve más despacio que el scroll (0,1 suave · 0,4 fuerte). Para fondos o imágenes decorativas. |
| `data-tilt` | Tarjeta con inclinación 3D y brillo. `data-tilt="12"` = más grados (8 por defecto). **Ya se pone solo en todas las `.tarjeta-centro`.** La tarjeta necesita `position: relative` (el brillo es un `::after`). |
| `data-magnetico` | Botón magnético. **Ya lo tienen `.btn-feria` e `.inscribete`.** |
| `data-cursor="grande"` | El cursor crece encima aunque no sea un enlace o un botón. |
| `data-escena-portada` | Contenedor del canvas 3D (solo en `index.php`). |

Sin atributos:
- Cada `.seccion` que no tenga ningún `data-anim` dentro anima sola su título y sus bloques al llegar.
  Si una sección lleva `data-anim`, se respeta lo que pongas y no se añade nada.
- Las `.contador-caja` «se montan» al llegar.
- El texto de la portada (`.portada-texto > *`) entra al cargar.

Reglas:
- No pongas `data-anim` en algo que ya se ve al cargar si no hace falta: se animará al instante.
- Con «reducir movimiento» no se anima nada y todo se ve en su sitio. Sin JS, también.
- Si haces un panel con scroll propio, Lenis lo respeta (`allowNestedScroll`). Para que Lenis lo ignore del todo: `data-lenis-prevent`.
- Para parar el scroll suave (por ejemplo, con un modal abierto): `window.__lenis?.stop()` y `start()`.

## Pruebas
- `index.php?sin-webgl` enseña la portada como si el navegador no tuviera WebGL (imagen fija).
- En la consola: `__escena.fps` da los fotogramas por segundo de la portada.
- Con el pabellón abierto: `__pabellon.stands` (cuántos hay), `__pabellon.llamadas()` (llamadas de dibujo) y `__pabellon.puntoDe(i)` (dónde está en pantalla el stand `i`).

## Capa «reels» (`reels.js` + `css/reels.css`)

Se carga antes que `main.js`. Reglas de `docs/ESTRATEGIAS_VISUALES.md`. Sin JS o con «reducir movimiento» no hace nada.

| Atributo / clase | Efecto |
|---|---|
| `data-reel-cascada` | En un contenedor: sus hijos entran en cascada de 60 ms (600 ms cada uno) al llegar con el scroll. Usa la propiedad `translate`, así no pisa el `transform` de la plaza, del tilt ni de Flip. |
| `data-reel-contar="N"` | Cuenta de 0 a N en 1200 ms al entrar en pantalla. Pon el número también en un `visually-hidden` y `aria-hidden` en el que cuenta. |
| `data-reel-loop` | Las animaciones CSS del elemento se pausan fuera de pantalla. |
| `.titular-reel` + `<em>` | Titular grande (≥ 44 px en móvil) con la palabra clave en azul y barra amarilla. |
| `robot_guia("frase")` | (`robot-guia.php`) Robot guía común; frase de 8 palabras o menos. |
