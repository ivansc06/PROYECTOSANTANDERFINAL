# Estado del proyecto · chat «Diseñador» · 03/12/2026

Para retomar tras un `/clear`. Lee también `CLAUDE.md`, `docs/PLAN_CLAUDE_CODE.md`, `docs/TRASPASO_CLAUDE_CODE_03-12.md` y `docs/registro-ia.md`.

## Roles
- **Este chat (Diseñador):** front-end, JS, CSS, 3D, vídeos y maquetación.
- **Otro chat de Claude Code:** git y merge. Avisarle de que `programa.php` se ha rehecho.
- Reglas: nada de commit ni push sin que Diego vea el diff y diga que sí (un commit por fase, sin `Co-Authored-By` de Claude en este repo compartido). Nada de CDN, claves, caras ni vídeos en git. No gastar créditos de ningún servicio.

## Entorno
- Rama `rediseno-3d` (sin commit de todo lo de abajo). Servidor local: `C:\xampp\php\php.exe -S 127.0.0.1:8088 -t web` desde la raíz del repo → http://127.0.0.1:8088/index.php
- Pruebas: `C:\xampp\php\php.exe herramientas/pruebas.php` → 34 OK, 0 fallos (última ejecución).
- Node para comprobar sintaxis JS: `C:\Users\13die\.cache\codex-runtimes\codex-primary-runtime\dependencies\node\bin\node.exe --check` (copiar el `.js` a `.mjs`). Todos los JS propios validados.
- BBDD local `datos/feria.sqlite` (ignorada en git): sin cuentas ni votos. `ESQUEMA_VERSION` = 5.
- `web/lib/nucleo.php` estaba truncado: añadí `carpeta_privada()` y `comprobar_archivo_privado()`. Sin ellas `db()` falla.

## Lo hecho (resumen)
- **Portada:** azul con estrella 3D, 3 cifras con contador 0→N, logo constelación y favicon.
- **Empresas (`empresas.php`, `empresa.php`, `mercadillo-puesto.php`, `css/mercadillo.css`, `js/mercadillo.js`):** mercadillo isométrico CSS+SVG en cascada de 60 ms; 20 empresas en `web/empresas.txt` (`nombre|sector|descripción|centro|logo|sala|proyecto_url|fuente`).
- **Centros (`centros.php`, `centro.php`, `lib/centros_red.php`, `css/centros-destacados.css`, `js/pabellon.js`, `js/filtro-centros.js`):** 20 centros, anfitriones Santo Ángel (Zaragoza) y Santander destacados, pabellón 3D con instancing y teclado.
- **Programa (`programa.php`, `css/mapa.css`, `js/mapa-programa.js`, `js/programa-sol.js`, `js/sol-shaders.js`, `js/sol-robot.js`):** estrella-sol 3D con shader propio, ruta coral por los 10 actos del 03/02/2027 (`$programa` en `config.php`), robot con traje térmico que viaja de parada en parada (zoom 1→1,6 en 900 ms, pausa 1200 ms, panel 450 ms). Panel con sala, `.ics`, Google Calendar y Outlook; estados «Programado/En emisión/Finalizada». Alternativas: lista sin JS/WebGL, `prefers-reduced-motion`, versión ligera en móvil (se desactiva sola bajo 30 fps). `lib/mapa-programa.php` (antiguo, mapa SVG) ya no se incluye; borrarlo es decisión de Diego.
- **Concursos (`concursos.php`):** 4 piezas verticales 9:16 con póster y etiqueta «Vídeo generado con IA»; acepta `.webm` y `.mp4`. Guiones y prompts de Veo en `docs/GUIONES_CONCURSOS.md`.
- **Reels:** `docs/ESTRATEGIAS_VISUALES.md` (23 piezas, 12 reglas), `docs/REFERENCIAS_REELS.md` (enlaces), `docs/proceso/revision_reels.md`, `css/reels.css`, `js/reels.js`, `robot-guia.php`.
- **Fondos:** fotos decoloradas como en `centros.php` en todas las páginas (`css/fondos.css`, `img/fondos/*.webp`, `$fondoPagina` en `header.php`).
- **Limpieza final hecha:** quitados `window.__escena`, `__pabellon`, `__mercadillo`, `__programaSol`, `__lenis` y el interruptor `?sin-webgl`. 15 páginas sin «ejemplo», «pendiente» ni «próximamente» visibles. Consola limpia, 0 peticiones externas. Capturas en `docs/proceso/despues/` (prefijos `sol_`, `fondos_`, `mercadillo_`, `centros_`, `reels_`, `pabellon_`).
- **Investigación:** `docs/INVESTIGACION_EMPRESAS.md`, `docs/INVESTIGACION_CENTROS.md`, `docs/PENDIENTES_DE_LA_ORGANIZACION.md`.
- **Escritorio:** `C:\Users\13die\Desktop\Organizacion_IA\` (141 archivos, carpetas 00–10: método, agentes, chica IA, herramientas, negocio, portfolio, Instagram IA, plan de 13 semanas hasta 07/03/2027, ejercicios, diario). Excluida del repo git de `C:\Users\13die` (remoto público) con `.git/info/exclude`. Los datos marcados «verificar» (precios, IDs de modelos, normativa) hay que comprobarlos. `secretario.py` y FFmpeg no se han probado.

## Pendiente
1. **Vídeos de concursos: HECHOS el 03/12** con Gemini Omni 1.2 Flash (Veo ya no está en AI Studio) y montados con FFmpeg: `pitch.mp4`, `detras.mp4`, `spot.mp4` y `socio.mp4` en `web/videos/concursos/` (0,5-0,8 MB cada uno) y pósters nuevos en `web/img/concursos/`. **Diego:** verlos, dar los cambios que quiera y subir los 4 `.mp4` por FTP a `/var/www/Grupo8/videos/concursos/` (`.gitignore` excluye `*.mp4`). Borrar del servidor los 4 `.webm` de prueba (`concursos.php` ya prefiere el `.mp4`, pero conviene quitarlos). Scripts: `herramientas/generar_videos_concursos.py` y `herramientas/montar_videos_concursos.py`; detalle y coste en `docs/registro-ia.md`.
2. **Confirmar con la fuente:** foros 2025 (noticia de Los Corrales, error 526), enlaces «Ver publicación del centro» de concursos, permiso de fotos de `web/img/red-centros/` (Diego dijo que los permisos están bien).
3. **Propuestas mías, no confirmadas por la organización:** duraciones, salas y descripciones de los actos, siglas de centros, textos de privacidad. 8 de las 20 empresas son anfitrionas, por lo que el dorado destaca menos.
4. **Merge de `main` en `rediseno-3d`** (chat de Code): chocará en `programa.php`, `config.php`, `hola.css`, `inscripcion.php`. Iván usa iconos de CDN (cambiar a SVG locales) y `Conferencia.png` con mayúscula (renombrar a minúscula, pasar a WebP). Una sola conexión a BBDD: `lib/db.php`.
5. **Sin verificar:** 60 fps solo medidos en este PC (no en el del centro ni en móvil real); pellizco táctil real; lector de pantalla; Firefox y Safari; un acto «En emisión» en vivo. El botón «¿Te ayudo?» tapa parte del texto de ayuda de la escena en móvil.
6. `web/js/LEEME.md` no incluye los módulos nuevos (`programa-sol.js`, `sol-shaders.js`, `sol-robot.js`, `mercadillo.js`, `reels.js`).
7. Residuos internos no visibles: columna `centros.ejemplo`, clases y rutas `ejemplo-NN.svg` en `img/emblemas/`.
8. Commit/push: solo con visto bueno de Diego.

## Modelos usados
Haiku (`rapido`): lecturas y búsquedas. Sonnet (`normal`): datos, fondos, parte de `Organizacion_IA`. Opus (`experto`): rediseño con reglas de reels, programa estrella-sol y el resto de la carpeta de estudio.

---

## Ronda 2 (03/12, tarde): cambios pedidos por Diego, hechos

Verificado al final: `php -l` y `node --check` de todo, `herramientas/pruebas.php` 48 OK / 0 fallos, 11 páginas sin textos de hueco, BBDD local con 0 cuentas y 0 votos. Sin commit.

- **Cursor** (`js/cursor.js`): la estrella con estela solo existe en la portada (`esInicio()`); el resto de páginas usa el cursor del sistema. Diego debe probarlo con su ratón sobre el sol de Programa.
- **Mercadillo** (`empresas.php`, `empresa.php`, `css/mercadillo.css`, `empresas.txt`): el hover parpadeaba porque movía el propio puesto; ahora se mueven los hijos. Botón «Ver el proyecto del centro ↗» (pestaña nueva) con URL https en las 20 empresas. Corrales enlaza a la web del centro (su noticia daba error 526). Sin comprobar que cada URL nueva abra.
- **[ROBOT]** (`robot-guia.php`, `js/robot-mascota.js`, `css/inmersion.css`, `titulo-pagina.php`, logo, `docs/APRENDIZAJES_AGENTES.md`): mascota pulsable con menú en todas las páginas; en la portada crece en la esquina tras el 45 % de la cabecera; en las demás se asoma por el tejado del título y salta a la esquina a los 240 px de scroll (activa `body.inmersion`: azul noche con tonos amarillos). Títulos con la fachada de Santo Ángel dibujada detrás. Logo nuevo sin cuadrado: estrella con brújula.
- **[FORMULARIOS]** (`votar.php`, `login.php`, `registro.php`, `salir.php`, `menu-usuario.php`, `lib/auth.php`, `css/usuario.css`, `js/usuario.js`): el aviso de inactividad salía a quien nunca había entrado (la sesión se cerraba a los 30 min); ahora solo cierra con cuenta abierta, a los 60 min. Votos por empresa (tabla `votos_empresas`, `ESQUEMA_VERSION` 6, también en `base_datos.sql`), desplegables por premio, aviso «Sí, iniciar sesión / No volver a mostrar», menú de usuario y login simplificado con pestañas. Decisiones suyas a revisar: casilla única de edad + privacidad y cierre a 60 min. La tabla `votos` antigua solo la usa ya `admin/index.php`. `mi-cuenta.php` aún muestra «Pendiente de votar».
- **Concursos en viñetas** (`concursos.php`, `css/vinetas.css`, `js/vinetas.js`): 4 viñetas horizontales con estrella y estela en la transición; apiladas sin JS y con reducir movimiento. **Centros en cajón metálico** (`css/cajon-metal.css`, `centros.php`, `centro.php`).

### Pendiente de esta ronda
1. **Vídeos de concursos (punto 5 de Diego):** NO generados. La clave de Gemini guardada en `~/.claude/gemini_api_key.txt` funciona pero no da acceso a ningún modelo Veo (los 4 identificadores dan «no encontrado»; probablemente proyecto sin facturación). Opciones: Diego los genera en Google AI Studio con «Veo 3.1 Lite» a 720p vertical (unos 0,05 $/s según prensa, ≈1,6 $ los 4 vídeos de 8 s; precio sin confirmar en la página oficial), o aporta una clave con facturación. Quitar del prompt la frase del subtítulo en pantalla (Veo deforma el texto; la web ya pone el subtítulo). Guardar como `pitch/detras/spot/socio.mp4` en `web/videos/concursos/`.
2. `.btn-feria` (azul con texto amarillo) en Programa y Centros: contraste 4,34:1, por debajo de AA; arreglar en `hola.css`.
3. `web/js/LEEME.md` sin los módulos nuevos (`robot-mascota.js`, `vinetas.js`, `usuario.js`, `programa-sol.js`, `sol-*.js`, `mercadillo.js`, `reels.js`).
4. El botón «¿Te ayudo?» tapa parte de contenido en móvil.
5. Sin verificar: móvil físico, lector de pantalla, Firefox/Safari, hover táctil, 60 fps en el PC del centro.
6. Commit y push solo con visto bueno de Diego. Este es «el último commit antes del retoque final» que Diego quiere entregar mañana.
