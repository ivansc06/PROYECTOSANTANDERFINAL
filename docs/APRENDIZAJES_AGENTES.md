# Aprendizajes para los agentes · web Business Match 2027

Sacado de `docs/registro-ia.md`, `docs/ESTADO_DISENADOR_03-12.md` y del trabajo del agente [ROBOT] (03/12/2026).
Léelo antes de empezar: ahorra investigar dos veces y gastar el modelo caro en lo fácil.

## 1. Lo que ya está resuelto (no lo vuelvas a investigar)

| Tema | Dónde está la respuesta |
|------|-------------------------|
| Arrancar la web | `C:\xampp\php\php.exe -S 127.0.0.1:8088 -t web` desde la raíz → http://127.0.0.1:8088/index.php |
| Pruebas | `C:\xampp\php\php.exe herramientas/pruebas.php` (48 OK a 03/12 noche; antes eran 34) |
| Sintaxis JS | `C:\Users\13die\.cache\codex-runtimes\codex-primary-runtime\dependencies\node\bin\node.exe --check` (copia el `.js` a `.mjs` si usa `import`) |
| Capturas y pruebas de navegador | Playwright de Python ya instalado: `chromium.launch(channel="msedge")`. Viewports 1440×900 y 390×844 |
| Paleta, reglas de movimiento | `docs/ESTRATEGIAS_VISUALES.md` (12 reglas, duraciones en `css/reels.css`) |
| Fondos de foto | `css/fondos.css` + `$fondoPagina` en `header.php`. 4 variables: `--fondo-gris`, `--fondo-blur`, `--fondo-velo`, `--fondo-cima` |
| Datos de centros y empresas | `docs/INVESTIGACION_CENTROS.md`, `docs/INVESTIGACION_EMPRESAS.md`; lo no verificable en `docs/PENDIENTES_DE_LA_ORGANIZACION.md` |
| Reels de referencia | `docs/REFERENCIAS_REELS.md` y `docs/ESTRATEGIAS_VISUALES.md` (23 piezas ya analizadas) |
| Robot guía | Un solo dibujo: `robot_svg()` en `web/robot-guia.php`. Mascota con menú: `robot_mascota()` + `js/robot-mascota.js` |
| Título de página | `titulo_pagina($titulo, $subtitulo, $opciones)` en `web/titulo-pagina.php` (lo carga `header.php`). Solo admite `<em>` |
| Modo inmersión | `<body class="inmersion">` (lo pone el robot al bajar 240 px). Colores en `css/inmersion.css` §4 |
| Logo | `<svg class="marca-estrella">` en línea en `header.php` (colores por CSS); sueltos en `img/marca-constelacion*.svg` y `favicon-constelacion.svg` |
| Votos, sesión, login | Entrada [FORMULARIOS] del registro: `lib/auth.php`, `votos_empresas` (esquema 6), `menu-usuario.php` |

**Trampas conocidas**
- Varios agentes editan a la vez: relee justo antes de cada `Edit` y nunca reescribas `header.php`, `hola.css` ni páginas ajenas enteras.
- Un `?>` dentro de un comentario `//` de PHP cierra el bloque PHP. No escribas ejemplos con `<?= ... ?>` en comentarios.
- Playwright no hace clic en elementos que flotan con animación («element is not stable»): usa `force=True`.
- `set_content()` de Playwright no carga imágenes `file://`: navega antes a `http://127.0.0.1:8088/` y carga desde ahí.
- `concursos.php` da un 404 en consola mientras no estén los `.mp4` de `web/videos/concursos/` (los pone Diego a mano; no es un fallo del código).
- El botón azul con texto amarillo (`.btn-feria` en programa y centros) da 4,34:1: por debajo de AA para texto normal. Lo tiene que decidir quien sea dueño de `hola.css`.
- Medir contraste a ojo engaña con fondos de foto: usa un script que busque el primer fondo opaco de cada texto (ver §4).

## 2. Qué modelo usar

| Tipo de tarea | Subagente | Ejemplos de este proyecto |
|---------------|-----------|---------------------------|
| Leer, buscar, listar, renombrar, resumir un doc | `rapido` (Haiku) | dónde se usa una clase, qué páginas llaman a `robot_guia()`, contar líneas, pasar capturas a una carpeta |
| Cambios con plan claro, datos, textos, CSS de una página, pruebas | `normal` (Sonnet) | fondos de foto, rellenar `empresas.txt`, cursor solo en inicio, hover del mercadillo, documentación |
| Diseño desde cero, 3D/WebGL, accesibilidad compleja, fallos raros, varias páginas a la vez | `experto` (Opus) | estrella-sol del programa, mercadillo isométrico, viñetas, sesión y votos, robot mascota + inmersión |

Si `rapido` o `normal` devuelven «NECESITA MODELO SUPERIOR», sube un nivel solo esa parte.

## 3. Gastar menos tokens

1. **Busca, no leas entero.** `grep -n` de la clase o función y abre solo esas líneas (`offset`/`limit`). `hola.css` tiene 760 líneas: casi nunca hace falta leerlo entero.
2. **Lee el estado antes de explorar.** `ESTADO_DISENADOR_03-12.md` (40 líneas) + las 3 últimas entradas de `registro-ia.md` dan el 90 % del contexto.
3. **Capturas pequeñas y pocas.** Haz una tanda de capturas, mira solo 3-4 representativas (escritorio, móvil, estado especial) y borra las de pruebas intermedias.
4. **Mide con scripts, no con capturas.** Contraste, scroll horizontal, fps, foco de teclado y errores de consola salen en texto con un solo script de Playwright; es mucho más barato que mirar imágenes.
5. **Ediciones pequeñas.** `Edit` con el trozo exacto; para varios reemplazos en un archivo tuyo, un script corto de Python con `assert s.count(a) == 1`.
6. **No repitas en el informe lo que ya está en el código o en el registro.** Una entrada por bloque de trabajo, con «Comprobado» y «Sin comprobar».

## 4. Recetas que ya funcionan

- **Contraste real sobre fondo de foto:** para cada elemento con texto, sube por los padres hasta el primer `background-color` con alfa ≥ 0,5; si llegas a `body`, usa el peor caso del velo (`#24394a` en inmersión, `#fafaf7` en normal). Script de referencia del agente [ROBOT]: mide todas las páginas en una sola ejecución.
- **Animar un elemento de un sitio a otro sin tirones:** técnica FLIP con `element.animate()` (solo `transform`), como `volarDesde()` en `js/robot-mascota.js`.
- **Transición de color de toda la página:** cambiar variables CSS en una clase de `<body>` y poner `transition` en las propiedades que las usan (así lo hace `.inmersion`). Las imágenes de fondo no se animan: las estrellas aparecen a la vez que el velo se oscurece y no se nota.
- **Accesibilidad de un menú flotante:** `<button aria-expanded aria-controls>`, foco al primer enlace al abrir, Escape cierra y devuelve el foco, flechas entre enlaces, cerrar al salir con Tab (`focusout` con `relatedTarget`) y con clic fuera (`pointerdown`). Mientras no se puede usar: `inert` + `aria-hidden`.
