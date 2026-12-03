# Registro de uso de la IA

## 02/12/2026 · Agente `normal` (Sonnet) · Adaptar la web a la solicitud de la organización

**Encargo:** aplicar los 5 puntos de la «Solicitud de Desarrollo y Mejoras Web» (portada, programa, empresas, concursos, pie) y arreglar lo de la auditoría (botón del asistente, accesibilidad, favicon, rutas, centros inventados).

**Qué hizo la IA:**
- Cambió la fecha a 3 de febrero de 2027, el menú (Inicio, Programa, Empresas, Concursos, Colegios) y la portada (subtítulo y dos botones grandes).
- Programa en horizontal con salas por confirmar, «Añadir a mi agenda» (`programa-ics.php`, Google Calendar, Outlook) y estado en directo.
- Empresas de ejemplo (`empresas.txt`, `empresas.php`, `empresa.php`) con buscador y filtro por colegio.
- Concursos (`concursos.php`) con 4 categorías; `reels.php` redirige con 301.
- Pie con @FeriaLSBM en Instagram y TikTok; sin teléfono ni correo de ejemplo.
- Auditoría: botón del asistente reubicado en móvil, `role="timer"`, enlace «Saltar al contenido», favicon, `file_exists` con `__DIR__`, centros solo de `centros.txt`, «Programa provisional», Administrativos ocultos mientras sean «Por confirmar».

**Qué decidió Diego:** pendiente de revisar. Debe elegir la fecha definitiva (config antiguo 18/03, SQL 15/03, solicitud 03/02), si se quedan ocultos los Administrativos y si Foros sigue sin estar en el menú.

## 02/12/2026 · Agente `experto` (Opus) · Capa «Cantábrico 3D» y portada 3D

**Encargo:** las funciones P1 del plan (§4) que son de movimiento: cursor con la estrella, scroll con historia, transiciones entre páginas, tarjetas con inclinación, botones magnéticos y la portada 3D con la estrella de La Salle sobre el mar. Todo en local (sin CDN), con alternativa sin WebGL y con «reducir movimiento».

**Qué hizo la IA:**
- Vectorizó la estrella oficial (`img/estrella-lasalle.png`) a `img/estrella-lasalle.svg` trazando su borde con un script (marching squares + simplificación); no la redibujó. Coincide con el PNG en un 96 % (IoU). Origen en `img/ORIGEN_ESTRELLA.md`.
- Creó `js/` con un módulo por función (`main`, `cursor`, `scroll`, `transiciones`, `tilt`, `magnetico`, `escena-portada`, `preferencias`) y `css/3d.css`; importmap en `header.php` y scripts en `footer.php`. Contrato de atributos (`data-anim`, `data-tilt`…) en `js/LEEME.md`.
- Portada 3D con three.js: estrella extruida con bisel y material dorado metálico, mar con shader GLSL propio (olas con ruido, espuma, degradado azul→turquesa, reflejo dorado de la estrella), partículas, paralaje con el ratón y cámara que se aleja con el scroll. Se pausa fuera de pantalla o con la pestaña oculta.
- Imagen fija (`img/portada-estatica.webp` y `-movil.webp`, 17 y 13 KB) sacada de la propia escena para cuando no hay WebGL o se pide menos movimiento.
- Cambió three.js a su versión minificada (`vendor/three/build-min/`): la portada pasa de 2,8 MB a 1,5 MB.
- Comprobó con Edge (Playwright): 60 fps, consola limpia, 0 peticiones a internet, contraste AA del texto sobre la escena (mínimo 5,7:1) y las versiones sin WebGL y con «reducir movimiento». Capturas en `docs/proceso/despues/index_3d_*.png`.

**Qué decidió Diego:** autorizó el rediseño 3D y la vectorización de la estrella a partir del PNG oficial.

## 02/12/2026 · Claude Code (Sonnet) · Filtro animado de centros (fase 3)

**Encargo:** terminar la fase 3 del plan: filtros animados con GSAP Flip en la lista de centros.

**Qué hizo la IA:**
- Creó `web/js/filtro-centros.js`: filtra mientras se escribe en el buscador (sin tildes ni mayúsculas), anima las tarjetas con Flip y actualiza el contador de stands. Respeta «reducir movimiento».
- En `centros.php` cargó `Flip.min.js` (ya estaba en `vendor/gsap/`) y añadió `data-texto` a cada tarjeta. Sin JS, el formulario sigue buscando en el servidor.

**Qué decidió Diego:** pendiente de probarlo en el navegador (en este PC no hay PHP, así que no se ha podido ejecutar).
**Nota:** `js/pabellon.js` (pabellón 3D en Centros) existe pero no tiene entrada propia en este registro.

## 02/12/2026 · Agente `experto` (Opus) · Pabellón 3D con los 20 centros

**Encargo:** que el «Modelo 3D» del pabellón (Centros) muestre los 20 stands con su color, emblema y nombre, use `stand_modelo`, tenga hover y clic a la ficha, se pueda usar con teclado y no gaste recursos.

**Qué hizo la IA:**
- `centros.php` pasa los datos al JS en un JSON (`#datos-pabellon`: id, nombre, siglas, color, emblema, modelo, url) y pone `data-id` en cada tarjeta. La lista de tarjetas sigue siendo el contenido.
- Reescribió `js/pabellon.js`: 20 stands en 4 filas con pasillos y un pasillo central turquesa; tres formas según `stand_modelo` (`clasico`, `arco`, `mirador`, los que ya existían en el panel de empresa). Emblema (logo subido o SVG de ejemplo) y nombre en una sola textura (atlas). Todas las piezas en `InstancedMesh`: 12 llamadas de dibujo para los 20 stands.
- Cámara orbital propia y limitada (arrastrar y botones girar/acercar/alejar/inicio; no hay OrbitControls en `vendor/` y no se descarga nada). Pinta solo cuando algo cambia; se para con la pestaña oculta y al cerrar libera geometrías, texturas y el contexto WebGL.
- Hover: el stand se ilumina, sale un marco amarillo y una etiqueta HTML con el nombre. Clic → `centro.php?id=N`; con el dedo, el primer toque enseña el nombre y el segundo entra. Tab recorre los stands (enlaces ocultos que resaltan el stand). El filtro en vivo apaga los stands que no coinciden; la búsqueda del servidor deja solo los encontrados.
- `centro_stand_modelo()` en `lib/consultas.php`: usa el modelo guardado; los centros EJEMPLO sin modelo reparten los tres para enseñar las variantes (no se guarda nada). `centro.php` usa la misma función para que la ficha coincida.
- Comprobó con Edge (Playwright) y una SQLite temporal: 20 stands, 60 fps arrastrando, consola limpia, 0 peticiones fuera, clic y doble toque llevan a la ficha, cerrar y reabrir, búsqueda `?q=E1` (10 stands), «reducir movimiento» (sin animación), `?sin-webgl` y móvil (sin botón, solo lista). Capturas en `docs/proceso/despues/pabellon_*.png` (en ellas el E01 está en coral con modelo «arco» para probar que el valor guardado manda).

**Qué decidió Diego:** pendiente de revisar (el aspecto, los tres modelos y si el reparto de modelos en los centros EJEMPLO le vale).

## 02/12/2026 · Claude Code (Sonnet, agentes `normal`) · Pruebas, emblemas y vídeos de ejemplo

**Encargo:** probar de verdad R1 y R2, dar emblema y vídeo a los 20 centros de ejemplo y reparar lo que saliera.

**Qué hizo la IA:**
- `herramientas/pruebas.php`: 34 comprobaciones sobre SQLite temporal (voto duplicado, votación cerrada, cuenta sin verificar, una empresa no edita el centro de otra, registro con casilla de 14 años y límite de intentos). Todas pasan.
- Las pruebas destaparon que `web/lib/nucleo.php` estaba truncado y la web no podía arrancar. Se repusieron `carpeta_privada()` y `comprobar_archivo_privado()`; `datos/` y `subidas/` quedan fuera de `web/` y de git.
- `herramientas/generar_emblemas.php`: 20 emblemas SVG ficticios y 20 pósteres de vídeo, pasados por el saneado de logos. Se usan solo si el centro no sube logo. Migración de esquema v3: un vídeo de muestra marcado EJEMPLO por centro.

**Qué decidió Diego:** pidió que los datos no fueran veraces. Pendiente de revisar el aspecto de emblemas y pósteres.

## 02/12/2026 · Codex y subagentes · Portada, centros, programa y concursos

- Portada y cuenta atrás con fotografías de `material/imagenesInterfaz/`. Coral `#ff6b4a` en la inscripción y el asistente. Brújula de circuito provisional en la marca de navegación.
- Tres símbolos vectoriales editables en `web/img/marca-*.svg`. Lámina generada con Recraft V4.1 Flash en [ElevenLabs](https://elevenlabs.io/app/flows/N4wnLey3noS1m7ldbT5v). La estrella alude a la tradición lasaliana. El puente remite a la formación profesional en metal y electricidad documentada para Santo Ángel. [Manual de identidad](https://lasallebp.org/wp-content/uploads/2024/10/ESP_LaSalle_Guidelines-1.pdf#page=10) · [BOE de 1975](https://boe.es/boe/dias/1975/12/17/pdfs/A26195-26196.pdf#page=1).
- Directorio de La Salle con 20 tarjetas, imágenes, estudios y emblemas locales distintos. Es una selección editorial de la red. Los stands de participantes se muestran aparte. [Directorio de La Salle FP](https://centros.lasallefp.com/).
- Programa con seis escalas traducidas del PDF. El mapa acerca cada escala y el robot recorre la ruta. Los horarios de respaldo aparecen como provisionales.
- Concursos con cuatro animaciones en WebM generadas localmente con código asistido por IA. Tres parten de antecedentes documentados en Zaragoza y Santander y la cuarta es una propuesta del equipo. Las fuentes aparecen en las tarjetas. Los WebM se sirven desde `web/videos/concursos/`, que se gestiona fuera de Git según la convención del proyecto.
- La referencia de Claude pide iniciar sesión. Para cotejar el estilo de los vídeos hace falta la referencia exportada o capturas. El listado oficial de participantes y los patrocinios de 2027 siguen pendientes de confirmación por la organización.

Comprobación de Concursos. Si un WebM falta o falla al reproducirse, la ficha conserva el póster y muestra un aviso. Verificado en Edge a 390 y 1440 px, junto con el filtrado por categoría. FFmpeg solo detectó el campo del codificador en los cuatro WebM.
Revisión del directorio. La ficha de Barceloneta muestra un recorte de la fachada de su folleto oficial, con la procedencia en el catálogo. La ficha de Santander identifica su foto como histórica e incluye Infantil, Primaria, ESO y Bachillerato según su proyecto educativo.
La tarjeta de Centros de la portada lleva al directorio nacional, con margen para que el menú fijo deje visible el título. Comprobado a 390 y 1440 px.
Concursos enlaza la página exacta de Estelas y de Tu Voz, y la publicación de Santander sobre el relato corto. Las fichas especifican cuándo el centro convocó el reto, cuándo participó un alumno y cuándo actuó como sede.
Centros abre con las 20 fichas del directorio. La portada enlaza por separado al pabellón, que identifica los stands de demostración hasta que la organización confirme los participantes. Accesos comprobados a 390 y 1440 px.

Entrega en Git. La rama rediseno-3d reúne el código, la documentación y los recursos web revisados. Vídeos, voces, originales de referencia y capturas se conservan fuera del repositorio público. Cuando una foto de centro solo está disponible en local, la ficha muestra el emblema en la copia pública.

## 03/12/2026 · Agente `normal` (Sonnet) · Investigación de empresas reales y datos de «Empresas»

**Encargo:** investigar las ediciones anteriores de Business Match y proyectos reales de alumnos de los centros La Salle, y preparar los datos de `empresas.txt` (20 empresas, con proyecto real y fuente cuando exista).

**Qué hizo la IA:**
- Buscó y leyó webs de Santo Ángel, Santander, Manlleu, Gràcia, Mollerussa y la red de ferias de Fundació Inform. Resultado en `docs/INVESTIGACION_EMPRESAS.md`: solo apareció una edición real (Business Match 2025, en la web de Los Corrales, que el servidor no deja abrir); no se encontraron la I y la II.
- Reescribió `web/empresas.txt` con 20 empresas simuladas (4 por centro), formato de 8 columnas; 5 llevan enlace a una página real del centro comprobada.
- Ajustó `leerEmpresas()` de `funciones.php` para aceptar 6 a 8 columnas y devolver `proyecto` y `fuente` (compatible con el formato antiguo). Sin ese cambio el parser descartaba en silencio las líneas de 8 columnas.

**Qué decidió Diego:** pendiente de revisar enlaces (abrir a mano los de corrales.lasalle.es y institucionlasalle.es) y de decidir si se quedan las 4 empresas de Santander, aunque el colegio no tenga FP.

## 03/12/2026 · Agente `normal` (Sonnet) · Centros reales, anfitriones y tarjeta completa

**Encargo:** sustituir «Centro EJEMPLO 01…20» por 20 centros de la red La Salle, destacar a Santo Ángel y Santander como anfitriones y rehacer la tarjeta de centro.

**Qué hizo la IA:**
- Reutilizó el directorio ya existente (`web/lib/red-centros.json`) y contrastó con WebFetch las webs de Santo Ángel y Santander y tres fichas del directorio de La Salle FP (Santo Ángel, Mollerussa, Palma). El resto de ciclos se copió del JSON sin reabrirlo. Detalle en `docs/INVESTIGACION_CENTROS.md`.
- Nuevo `web/lib/centros_red.php` con los 20 centros, el número de plaza (emblema, modelo de stand, póster) y la migración. `ESQUEMA_VERSION` pasa a 4; `base_datos.sql` lleva los mismos `UPDATE`, idempotentes. `emblema_ejemplo()`, `video_ejemplo()` y `centro_stand_modelo()` buscan el número por el nombre de la red (o por las siglas E01…E20 si la plaza aún no se ha renombrado).
- `centros.php`: sección «Centros anfitriones» con tarjetas dobles (insignia dorada, borde y sello de la estrella, enlace a la web oficial) y «Resto de centros» debajo. Las dos secciones comparten la misma lista, así que el filtro en vivo y el pabellón 3D siguen contando 20 sin duplicados. `filtro-centros.js` solo oculta el rótulo de un grupo cuando no queda ninguna tarjeta suya.
- Tarjeta: foto, escudo arriba a la derecha, ciudad, descripción y etiqueta «Participación por confirmar». `centro.php` muestra insignia, etiqueta y foto. Estilos en `web/css/centros-destacados.css`.
- Pruebas: `herramientas/pruebas.php` 34 OK. Comprobado en Chrome: filtro («santander» 1, «madrid» 2, vacío 20), pabellón 3D con los 20 stands y sin errores de consola, sin desbordamiento horizontal a 390 px. Capturas en `docs/proceso/despues/centros_*`.

**Qué decidió Diego:** pidió destacar Santo Ángel y Santander; pendiente de revisar nombres de centros, de confirmar el permiso de las fotos y de dar la lista real de participantes.

## 03/12/2026 · Claude Code (Sonnet, agente `normal`) · Fondos con foto y logo «estrella-constelación»

**Encargo:** que la foto de la portada esté tonada en azul o blanco, que el resto de páginas tengan un fondo parecido con menos blanco plano, y diseñar el logo de la opción A (estrella-constelación).

**Qué hizo la IA:**
- Fotos optimizadas a WebP en `web/img/fondos/` (10 archivos, de 9 a 75 KB): la fachada de Santo Ángel en duotono azul para la portada (1440 y 800 px) y cuatro fondos neutros (fachada, noche, aula, pabellón) en dos tamaños. Los neutros se hornean en «alta clave» (todo píxel ≥ 165) para que el texto oscuro mantenga contraste AA.
- `web/css/fondos.css`: familia de clases `fondo-portada`, `fondo-fachada`, `fondo-noche`, `fondo-aula`, `fondo-pabellon` (foto) y `fondo-clara`, `fondo-azul` (tono). Capa fija con desenfoque suave, velo de color de la paleta y parallax con `animation-timeline: scroll()` (solo con `prefers-reduced-motion: no-preference`). La portada pasa a azul oscuro con texto blanco y subtítulo amarillo.
- `web/header.php`: variable `$fondoPagina` (cada página puede definirla antes del `require`) con valor por defecto por nombre de página; se vuelca en `<body class="fondo-…">`. Ninguna página interior se ha tocado.
- Logo: `marca-constelacion.svg` (icono con insignia, nodos que pulsan con CSS y reduced-motion), versiones `-claro` y `-oscuro` sin insignia, `favicon-constelacion.svg` y `logo-business-match.svg` / `-oscuro.svg` con `<text>` en Outfit. Cambiado en `navbar-brand` y en el favicon.
- Comprobación de contraste con capturas (peor caso del 1 % más oscuro del fondo): texto gris #4d5c72 entre 4,5 y 5,2 en todas las páginas, tinta del cuerpo por encima de 9. Capturas en `docs/proceso/despues/fondos_*`.

**Qué decidió Diego:** eligió la opción A del logo; pendiente de revisar el color de la portada.

## 03/12/2026 · Claude Code (Opus, agente `experto`) · Programa como mapa del tesoro tecnológico (4.5)

**Encargo:** convertir el Programa en un mapa del tesoro tecnológico (sin nada de One Piece) con zoom, panel por acto y un robot que hace el recorrido, sin perder ninguna función de la agenda.

**Qué hizo la IA:**
- `web/programa.php` reescrito. El contenido real es una **lista vertical** (línea temporal con iconos SVG propios: micro, mesa redonda, vitrina, red, herramientas y trofeo; nada de CDN). Cada acto mantiene sala de Meet/Teams (o «Sala · PENDIENTE»), «Añadir a mi agenda» (.ics, Google y Outlook con los mismos helpers), estado «Próximamente / En emisión / Finalizada» (calculado ya en el servidor, así que sirve sin JS) y la etiqueta EJEMPLO. Aviso «Programa provisional», agenda completa .ics, enlace al programa oficial (PENDIENTE mientras `$enlaceProgramaOficial` esté vacío) y foros.
- El **mapa** se genera en PHP como SVG (pergamino-holograma con rejilla, islas con curvas de nivel, pistas de circuito a 45° entre actos, rosa de los vientos con la estrella de La Salle, cartela y la X del tesoro). Va oculto y lo activa `web/js/mapa-programa.js`: selector Mapa/Lista (en el móvil empieza en Lista), zoom con rueda, pellizco y botones −/+/mapa completo, arrastre, teclado (flechas, +, −, 0, Tab por las paradas, Enter abre, Esc cierra) y panel con la ficha del acto (se copia de la lista, una sola fuente).
- «Iniciar recorrido»: un robot propio en SVG recorre la ruta con `getPointAtLength` (sin MotionPath), la cámara le sigue y en cada parada abre el panel con una barra de espera; botones Pausa, Siguiente y Detener. Con «reducir movimiento» salta de acto a acto sin animar.
- Rendimiento: zoom y desplazamiento con un único `transform` sobre el lienzo; `will-change` solo mientras se mueve. Medido: 60 fps durante el recorrido.
- `web/css/mapa.css` con todos los estilos (clases `pm-*`). En `config.php` solo se cambiaron los títulos de `$programa` por la traducción de Iván, para que mapa, lista y .ics digan lo mismo.
- Comprobado con Edge (Playwright) y Chrome: clic, zoom, arrastre, pellizco simulado, teclado, recorrido completo, reducir movimiento, sin JS (solo lista) y móvil 390 sin scroll horizontal; consola sin errores y 0 peticiones fuera. Capturas `docs/proceso/despues/mapa_*.png`.

**Qué decidió Diego:** pidió mapa del tesoro tecnológico con zoom y robot; pendiente de revisar.

## 03/12/2026 · Claude Code (agente `experto`, Opus) · Empresas como mercadillo isométrico

**Encargo:** el directorio de empresas seguía vacío de diseño. Convertirlo en un mercadillo con la estética de un anuncio de Instagram (torre isométrica de cabinas en corte, pastel, de juguete), sin copiar contenido ni marcas. Mantener buscador, filtro, ficha, sala virtual y «Empresa simulada»; añadir «Ver proyecto de los alumnos» y la fuente.

**Qué hizo la IA:**
- Eligió CSS + SVG isométrico en vez de three.js: el texto es HTML real, no depende de WebGL y solo anima `transform` (60 fps). Proyección isométrica propia en PHP (`web/mercadillo-puesto.php`): tarima, paredes en corte con pizarra y estante, toldo a rayas, mostrador, maceta y un muñeco. Colores pastel según el sector.
- Plaza al tresbolillo en escritorio (`web/js/mercadillo.js`) con árboles, piscina con flotador y monedas en los huecos; vista «Tarjetas» (la misma sin JS) y lista en móvil. Animaciones: el toldo ondea, el muñeco respira y saluda, y las monedas botan; se pausan fuera de pantalla y desaparecen con «reducir movimiento».
- Buscador sin tildes, filtro por colegio, `?q=` y `?centro=` en la dirección, puestos anfitriones (Santo Ángel y Santander) primero y con borde dorado.
- `funciones.php`: `leerEmpresas()` acepta 6 a 8 columnas y da `proyecto` (solo http/https) y `fuente`. Antes descartaba las líneas de 8 columnas.
- Comprobado en Edge (Playwright): 20 y 8 puestos, buscador, filtro, sin resultados, Tab, hover, móvil 390 px sin scroll horizontal, sin JS, «reducir movimiento», ficha con y sin proyecto. 60 fps, 0 solapes, consola limpia y 0 peticiones fuera. Capturas en `docs/proceso/despues/mercadillo_*.png` (antes: `docs/proceso/antes/mercadillo_antes_*.png`).

**Qué decidió Diego:** pidió estética mercadillo según vídeo de Instagram; pendiente de revisar.

## 03/12/2026 · Claude Code (Sonnet, agente `normal`) · Fondos de foto en todas las páginas con la decoloración de centros

**Qué decidió Diego:** pidió fondo de foto en todas las páginas con la decoloración de centros.

**Qué se hizo:**
- Medido en `centros.php` (fachada clara): foto con `grayscale(.25) blur(2px)`, velo blanco roto `rgba(250,250,247,.62)` y toque azul `rgba(120,170,225,.14)` en los primeros 420 px. Ahora son 4 variables CSS (`--fondo-gris`, `--fondo-blur`, `--fondo-velo`, `--fondo-cima`) en `web/css/fondos.css` y valen igual para todas las páginas; `fondo-clara` y `fondo-azul` ya no cambian el velo.
- Por qué se veía poca foto en las demás: además del velo del 66 % o del 93 %, `main > .seccion`, `.cabecera`, `.pagina-empresas/concursos` y `.creadores` tenían fondo sólido. Ahora son transparentes (las tarjetas siguen blancas); el pie lleva la misma foto bajo un azul oscuro al 90 %.
- Fotos: se reequilibraron `noche` y `pabellon` al mismo brillo y color que `fachada` y se añadieron `feria` y `nave` (WebP de 14 a 41 KB, desde `material/imagenesInterfaz/`).
- `web/header.php`: reparto de foto por página y por carpeta (`admin/` y `empresa/` ya no heredan la portada de su `index.php`).
- Contraste medido con Playwright tapando el contenido (1 % más oscuro del fondo, 3 posiciones de scroll, 1440 y 390): cuerpo ≥ 10,8, gris #4d5c72 ≥ 5,0, azul de títulos ≥ 4,68, enlaces ≥ 6,3. AA en todas.
- Sin parallax con `prefers-reduced-motion`. Capturas en `docs/proceso/despues/fondosv2_*`.

## 03/12/2026 · Claude Code (agente `normal`, Sonnet) · Datos finales: sin demo ni huecos

**Qué decidió Diego:** pidió quitar toda demo y huecos, versión casi final: todo sacado de los PDF de referencia y de lo investigado.

**Qué se hizo:**
- Barrido de «Ejemplo», «Pendiente», «Por confirmar», «Programa provisional», «Próximamente», salas «#» y vídeos de muestra en `web/`. Cada caso se rellenó con contenido coherente o se omitió el bloque entero (ficha de centro sin contacto ni vídeos, botón de sala sin enlace, programa oficial sin URL).
- `config.php`: programa del 3 de febrero de 2027 con 10 actos (hora de inicio y fin, descripción y sala del propio evento), foros reducidos a lo verificable (edición 2025), categorías de concurso con el texto del PDF, sin «Administrativos» por confirmar. `lib/agenda.php` y `programa-ics.php` usan la sala como ubicación y la descripción en el `.ics`.
- `empresas.txt`: 20 empresas simuladas con una presentación de 1-2 frases; sin fuentes ni enlaces que no fueran proyectos de alumnos.
- Esquema v5 (`lib/esquema.php` y `base_datos.sql`, idempotentes): instalación nueva con los 20 centros de la red, borrado de los vídeos «EJEMPLO:» y `ejemplo = 0`. Se quita `video_ejemplo()`; `emblema_ejemplo()` pasa a `emblema_centro()`.
- Concursos: «Vídeo generado con IA» visible en cada pieza y sin el aviso de «vídeo no disponible». Privacidad sin «demo» ni «PENDIENTE». Lo no verificable queda en `docs/PENDIENTES_DE_LA_ORGANIZACION.md`.

## 03/12/2026 · Agente `normal` (Sonnet) · Estrategias visuales de los reels virales

**Encargo:** analizar los reels de `docs/REFERENCIAS_REELS.md` y otros del nicho (vídeo con IA, interfaces 3D, mapas inmersivos) mirando la relación visibilidad / tamaño del canal, y convertirlo en reglas para la web.

**Qué hizo la IA:**
- Abrió en una pestaña propia las 21 piezas de la lista (Instagram, YouTube, TikTok) y 2 más de la búsqueda de YouTube; anotó solo las métricas visibles en pantalla y marcó «n/v» el resto. No se inició sesión, no se descargó ningún vídeo, no se gastó dinero. La pestaña se cerró al terminar.
- `docs/ESTRATEGIAS_VISUALES.md`: tabla de 23 piezas con ratio visibilidad/tamaño, patrones de las que rinden por encima de su tamaño, 12 reglas con CSS/JS en la paleta Cantábrico y checklist de revisión.
- Límites que quedan dichos en el documento: Instagram y TikTok no enseñan vistas (ratio con likes), algunos números pequeños son aproximados y no se pudieron capturar los fotogramas 0/1/3 s uno a uno. No se tocó código ni `web/`.

**Qué decidió Diego:** pidió usar las estrategias de los reels más virales.

## 03/12/2026 · Agente `experto` (Opus) · Maquetación con las estrategias de los reels

**Encargo:** que las herramientas, el diseño y los elementos 3D/gráficos (stands del mercadillo incluidos) se parezcan a los reels virales que Diego se ha ido mandando, aplicando las 12 reglas de `docs/ESTRATEGIAS_VISUALES.md`.

**Qué hizo la IA:**
- Capa nueva `web/css/reels.css` + `web/js/reels.js` (se carga antes que `main.js`) con tres atributos reutilizables: `data-reel-cascada` (entrada en cascada de 60 ms al llegar), `data-reel-contar` (0 → N en 1200 ms) y `data-reel-loop` (pausa fuera de pantalla).
- `web/robot-guia.php`: robot guía común (mismo dibujo que el del programa), flota cada 2,4 s, saluda al segundo 1 y dice una frase de ≤ 8 palabras. En portada, mercadillo, centros, concursos, foros y votación.
- Portada: titular oficial con solo «BUSINESS MATCH 2027» en grande y «MATCH» en amarillo, todo visible antes de 1 s, lema y 3 cifras que cuentan fuera de la primera pantalla, deriva de 12 s de la escena, cierre con «Inscríbete». El botón del asistente deja de ser coral (un solo coral por pantalla).
- Mercadillo: cascada de 60 ms por puesto, hover +8 px/+4 % en 220 ms con rebote, suelo que deriva y decoración en parallax (`mercadillo.css`, `mercadillo.js`).
- Concursos: cada vídeo en un marco de móvil 9:16 con pastilla, póster que se mueve, botón de reproducir y subtítulo grande palabra a palabra.
- Titulares cortos con palabra destacada y subtítulos de una línea en centros, concursos, foros y votación.
- Revisión de la checklist de 15 puntos página por página en `docs/proceso/revision_reels.md`; capturas `docs/proceso/despues/reels_*`. Consola limpia, 0 peticiones externas, 60 fps, 0 px de scroll horizontal en móvil, sin JS y con «reducir movimiento» comprobados con Edge.

**Qué decidió Diego:** pidió maquetar con las estrategias de los reels más virales; pendiente de revisar.

## 03/12/2026 · Agente `experto` (Opus) · Programa inmersivo: viaje por la estrella-sol con el robot

**Encargo:** convertir el programa en una escena inmersiva tipo «globo con ruta» (referencia: short de un mapa con ruta roja y paradas en cada isla) pero sobre una ESTRELLA-SOL, con el robot guía vestido para el calor recorriendo los 10 actos del 3 de febrero de 2027, sin huecos ni textos de «pendiente».

**Qué hizo la IA:**
- `web/programa.php`: escena 3D casi a pantalla completa encima de la lista; la lista de actos se queda siempre como contenido real (sin JS, sin WebGL, móvil y lector de pantalla). Se quita del DOM el mapa del tesoro SVG (`lib/mapa-programa.php` no se toca). La sala de cada acto sale como «lugar» con icono, sin estilo de hueco.
- `web/js/programa-sol.js` (three.js local): sol con shader GLSL propio (`web/js/sol-shaders.js`: flujo de plasma, granulación, manchas, fáculas, llamaradas, oscurecimiento del borde), corona que late cada 3000 ms, erupciones en arco, nebulosa azul Cantábrico y dos capas de estrellas con paralaje. Ruta coral con borde oscuro, pulsos que avanzan y el tramo recorrido en amarillo; circuito cerrado que une los 10 actos por hora. Cada acto es una isla hexagonal con torre e icono flotante, y un rótulo HTML proyectado (botón accesible: número, hora y título).
- `web/js/sol-robot.js`: el robot guía hecho con geometrías (casco plateado con visor dorado reflectante, traje aluminizado con franjas amarillas, guantes y botas gruesas, mochila refrigerante con tubos azules, antena coral y ojos turquesa). Anda, saluda en cada parada, salta con propulsor al pulsar otra parada y celebra al acabar.
- Viaje: «Iniciar viaje» baja desde el espacio, y en cada parada la cámara hace zoom 1 → 1,6 en 900 ms, espera 1200 ms y abre el panel en 450 ms (hora, título, descripción, sala, `.ics`, Google Calendar, Outlook y estado «Programado / En emisión / Finalizada»). El robot camina por la ruta y la cámara lo sigue; acaba volviendo al primer acto. Pausa, Siguiente y Detener. En reposo la cámara deriva y la estrella gira despacio.
- Interacción: arrastrar gira la estrella, la rueda acerca después de pulsarla (o con Ctrl, para no atrapar el scroll de la página), pellizco en el móvil, clic en rótulos o torres, teclado (flechas, +, −, 0, Tab por los rótulos, Escape). Con «reducir movimiento» no hay deriva ni vuelos: el viaje salta de acto en acto.
- `web/js/mapa-programa.js`: solo estados en directo y arranque (comprueba WebGL2; `?sin-webgl` enseña la lista). `web/css/mapa.css` rehecho sin los estilos del mapa SVG.
- Comprobado en Edge (Playwright): viaje completo (10 paradas y vuelta al acto 1), clic en rótulo, panel anterior/siguiente, Escape devuelve el foco, Tab gira la estrella hasta el rótulo, arrastre y rueda, pausa fuera de pantalla, sin WebGL, sin JS, «reducir movimiento» y móvil de 390 px sin scroll horizontal. 60 fps en reposo y en el viaje (escritorio y móvil emulado), consola limpia y 0 peticiones externas. Capturas en `docs/proceso/despues/sol_*.png`.

**Qué decidió Diego:** pidió programa inmersivo con estrella-sol y robot con traje térmico; pendiente de revisar.

## 03/12/2026 · Agente `normal` (Sonnet) · Cursor de estrella solo en el inicio

**Encargo:** en Programa el cursor amarillo no se veía sobre el sol ni sobre la viñeta azul; además, el cursor animado con estela solo debe existir en el inicio.

**Qué hizo la IA:** `web/js/cursor.js` ahora sale sin hacer nada si la página no es el inicio (`esInicio()`: `/`, `/web`, `index.php`). En el resto de páginas, incluido Programa, se usa el cursor normal del sistema operativo (alto contraste sobre naranja, amarillo y azul, mano en enlaces y botones, y `grab` en el visor del sol). Sin seguimiento retardado ni estela fuera del inicio. Se mantienen la exclusión táctil y `prefers-reduced-motion`.
**Comprobado:** en Chrome, el inicio tiene `cursor-propio` y capa de cursor; Programa no. Consola sin errores. `herramientas/pruebas.php`: 34 OK.

## 03/12/2026 · Agente `normal` (Sonnet 5.5) · Mercadillo: hover fiable y botón «Ver el proyecto del centro»

**Encargo:** arreglar los botones del mercadillo que a veces no respondían al pasar el ratón o pulsar, y añadir en cada puesto un botón que abra en pestaña nueva el proyecto o la web del centro La Salle.

**Causa del fallo:** el hover movía el propio `.puesto` (`translate: 0 -8px; scale: 1.04`) y los botones subían 2 px con `:hover`. Al cambiar el área bajo el cursor, el borde inferior del puesto y del botón dejaba de estar bajo el ratón, el hover se quitaba, volvía a su sitio, se reactivaba... y el puesto parpadeaba o el clic caía en otro elemento (p. ej. en el dibujo, que navega a la ficha).
**Qué hizo la IA:** el salto del hover lo hacen ahora los hijos (`.puesto-placa`, dibujo y cartel) y el `.puesto` no se mueve; cada `.mc-btn` lleva una zona de impacto fija con `::before`. Botón principal «Ver el proyecto del centro ↗» (`<a>` real, `target="_blank" rel="noopener noreferrer"`, con texto oculto que dice a dónde lleva) en la tarjeta y en la ficha; el botón secundario pasa a «Ver el stand». `web/empresas.txt`: las 20 empresas llevan URL y fuente (5 con páginas concretas ya investigadas del centro: Santo Ángel, Manlleu; el resto, la web oficial del centro de `centros.txt`).
**Comprobado:** `php -l` y `herramientas/pruebas.php` (34 OK); 20 enlaces https con `_blank`; prueba de impacto con `elementFromPoint` en 5 puntos de cada botón (vista Plaza y Tarjetas), 0 fallos; ratón real en el borde inferior de un botón, consola limpia. Capturas `docs/proceso/despues/mercadillo2_*`.

## 03/12/2026 · Agente `experto` (Opus 5.5) · Concursos en viñetas y centros en cajón de metal

**Encargo:** (5) concursos como tira de viñetas horizontal de cómic con una estrella-estela al pasar de una a otra; (6) centros dentro de una cajonera de metal cepillado, sin perder el dorado de los anfitriones, el filtro en vivo ni el pabellón 3D.
**Qué hizo la IA:** `concursos.php` reorganizado en 4 viñetas 9:16 (cartela con número, hashtag, póster/vídeo, subtítulo grande y etiqueta «Vídeo generado con IA»); `css/vinetas.css` y `js/vinetas.js`: tira con `scroll-snap` (swipe y scroll horizontal nativos), flechas, contador, puntos, teclado (flechas, Inicio, Fin), arrastre con ratón y clic en la viñeta plegada; la del centro se despliega y las vecinas se pliegan (escala y giro). Al cambiar, la estrella de la marca recorre el canto de la viñeta que se va con halo y estela (GSAP local; solo transform y opacity). Sin JS o con «reducir movimiento», rejilla apilada sin estela. Pestañas y respaldo del vídeo pasan a `vinetas.js`. Centros: `css/cajon-metal.css` (grises sacados de `--tinta` con `color-mix`, vetas, bisel, sombra interior), frente con placa «Pabellón · N stands» y tirador, y cada centro con etiqueta (siglas) y tirador; anfitriones chapados en dorado (`--cf-oro` en `centros-destacados.css`). `centro.php` con el mismo frente de cajón. `header.php`: solo los dos `<link>` nuevos.
**Comprobado:** `php -l` de los 4 PHP; sintaxis JS con node; consola sin errores en concursos, centros y ficha; estela a 59 fps de media (peor fotograma 34 ms) en este PC; contraste del texto sobre metal ≥ 5,07:1 (enlaces) y ≥ 8,7:1 (texto); filtro en vivo (1 stand con «santander» y vuelta a 20); sin scroll horizontal a 390 px. Capturas `docs/proceso/despues/vinetas_*` y `cajon_*`.
**Sin comprobar:** swipe con un dedo de verdad en el móvil, lector de pantalla, Firefox y Safari, y la estela con los vídeos reales. `herramientas/pruebas.php` está en rojo (7 fallos) por un cambio ajeno: `votar()` de `lib/consultas.php` ahora vota empresas y las pruebas siguen votando centros (`VOTO_CENTRO_INVALIDO`).
## 03/12/2026 · Agente [FORMULARIOS] `experto` (Opus 5.5) · Votos por empresa, sesión y acceso más sencillo

**Encargo:** (8) arreglar «Tu sesión se ha cerrado por inactividad» en Votación; cada premio como desplegable con las 20 empresas; aviso para quien no ha entrado («Sí, iniciar sesión» / «No volver a mostrar»); menú de usuario en el sitio de «Acceder». (9) Entrar y crear cuenta más sencillos sin perder seguridad.
**Causa del fallo:** `iniciar_sesion()` (`lib/auth.php`) abre sesión en todas las páginas (por el token CSRF) y aplicaba el cierre por inactividad a cualquiera, con o sin cuenta. Quien volvía pasados 30 min con el navegador abierto veía el aviso sin haber entrado nunca: la cookie dura lo que el navegador y PHP solo borra sesiones viejas 1 de cada 1000 visitas (`session.gc_probability = 1`, `gc_divisor = 1000` en XAMPP; en `C:\xampp\tmp` había sesiones de más de hora y media). Además, el aviso quedaba en cola y salía justo después de entrar bien, y un formulario abierto mucho rato acababa en una página en blanco con «La sesión del formulario ha caducado». Reproducido con curl antes de tocar nada.
**Qué hizo la IA:** el cierre por inactividad solo se aplica si hay cuenta dentro, y pasa a 60 min; al entrar se borra ese aviso de la cola; `requiere_login()` vuelve a la página de origen (`login.php?volver=votar.php`); con el CSRF caducado se vuelve a la misma página con un aviso amable, sin procesar nada. Votos: tabla nueva `votos_empresas` (esquema 6, también en `base_datos.sql` para MySQL) con clave estable sacada del nombre de la empresa (`empresa_clave()`), un voto por premio, y comprobación de permisos y plazo en la misma sentencia que inserta. `votar.php` rehecha: acordeón accesible (`aria-expanded`, `aria-controls`, panel `role="region"`) con las 20 empresas como opciones de radio, «Mis votos», aviso sin cuenta con cookie `feria_aviso_voto` (funciona también sin JS) y lista de solo lectura con enlace a cada ficha cuando no se puede votar. Menú de usuario (`menu-usuario.php`, incluido desde `header.php` con una línea): Mi perfil, Mis votos (n de 3), Alto contraste (se recuerda), Obtener ayuda (abre el asistente pixel art con el foco en su caja), Cambiar de cuenta y Cerrar sesión (`salir.php`, solo POST con CSRF); Escape cierra y devuelve el foco, clic fuera cierra y en móvil va dentro del menú plegado. `login.php` y `registro.php`: tarjeta única con pestañas Entrar / Crear cuenta, solo correo y contraseña (botón «Ver»), una casilla para la edad y la privacidad, un solo botón coral y mensajes amables; al crear la cuenta se entra directamente. Estilos en `css/usuario.css` y comportamiento en `js/usuario.js` (sin globales).
**Comprobado:** `php -l` de todo lo tocado; `node --check` de `usuario.js`; `herramientas/pruebas.php`: 48 OK, 0 fallos (14 nuevas: votos a empresas y sesión: sin cuenta no hay aviso, tras entrar no queda en cola, con 5 min de inactividad sigue dentro y vota, con más de 1 h se cierra). Prueba HTTP de punta a punta con una cuenta temporal: entrar desde Votación vuelve a Votación, 40 min sin actividad no echa, voto «¡Voto registrado!», token falso devuelve el aviso amable sin votar. Edge sin ventana: Escape, ayuda, contraste, «No volver a mostrar» (no vuelve al recargar) y consola sin errores. Capturas `docs/proceso/despues/formularios_*`. Contraste: el botón amarillo del header pasa a texto tinta (el azul sobre amarillo daba 4,3:1). La BBDD local queda sin cuentas, votos ni intentos y con la votación cerrada.
**Sin comprobar:** lector de pantalla real, Firefox/Safari, móvil físico, MySQL (solo SQLite) y la recogida de sesiones del servidor del centro. No hay capturas «antes» de estas páginas (las versiones anteriores están en git).
**Para Diego:** la casilla única de edad + privacidad y el cierre a los 60 min son decisiones mías; los votos de la tabla antigua `votos` (a centros) ya no se usan.

## 03/12/2026 · Agente [ROBOT] `experto` (Opus 5.5) · Robot mascota, inmersión en su mundo, títulos con el colegio y logo nuevo

**Encargo:** (A) que el robot guía sea mascota en todas las páginas del menú: se asoma al entrar sin poder pulsarse, aparece al bajar, saluda y abre el menú de páginas; en la portada crece al deslizar y dice «¡Elige un puesto y entra!». (B) Al aparecer, la web cambia a azul noche con amarillo, como si entráramos en su mundo. (C) Títulos más amarillos con el colegio La Salle Santo Ángel dibujado detrás. (D) Logo: estrella de la constelación con brújula, sin cuadrado de icono. (E) `docs/APRENDIZAJES_AGENTES.md`.
**Qué hizo la IA:**
- `web/robot-guia.php`: `robot_svg()` (un solo dibujo para todo), `robot_guia()` (si la página ya tiene título de inmersión no repite el robot: deja su frase para el saludo) y `robot_mascota()` (botón con `aria-expanded` y menú `<nav>` con las páginas de `$menu`). La pinta `footer.php` en la portada y en programa, empresas, ficha de empresa, concursos, centros, ficha de centro, votación y foros (`$modoRobot` en `header.php`).
- `web/js/robot-mascota.js`: en las páginas del menú el robot se asoma por el tejado del colegio del título (o por la esquina de arriba en las fichas, que no tienen ese título) con `inert`; al bajar 240 px (dos golpes de rueda; en páginas cortas, la mitad de lo que se pueda bajar, o a los 2,5 s si no se puede) vuela a la esquina con FLIP (solo `transform`), saluda con la frase de la página y pone `<body class="inmersion">`. Menú: Enter/Espacio abre y lleva el foco al primer enlace, flechas entre enlaces, Escape cierra y devuelve el foco, Tab fuera o clic fuera lo cierran. Portada: el robot crece al pasar el 45 % de la cabecera y se esconde al volver arriba; el robot de la portada también abre el menú con el ratón.
- `web/titulo-pagina.php`: `titulo_pagina()` con la fachada norte de Santo Ángel en SVG propio (bloque de 4 plantas con 60 ventanas en rejilla, pilares, planta baja acristalada, rótulo con la estrella sin texto y el ciprés; sin copiar la foto). Aplicado cambiando solo la línea del título en `programa.php`, `empresas.php`, `concursos.php`, `foros.php`, `votar.php` y `red-centros.php` (centros).
- `web/css/inmersion.css` (nuevo): logo, título, mascota y la inmersión. En la inmersión cambian variables: velo `rgba(9,27,43,.9)` sobre la misma foto de `fondos.css` con estrellas y un brillo amarillo arriba, menú en `#0b2236`, títulos amarillos con la palabra clave en blanco, el colegio «de noche» con ventanas encendidas en amarillo, y en claro solo el texto que va directo sobre el fondo (las tarjetas no se tocan). Transición de 900 ms. Sin coral nuevo. El robot va a la derecha, encima de «¿Te ayudo?» (abajo a la izquierda están los mandos del programa); en móvil, abajo a la derecha porque el asistente pasa a la izquierda.
- Logo: SVG en línea en `header.php` (estrella de cinco puntas con nodos, anillo y marcas de brújula, aguja norte amarilla y sur tinta) que en la inmersión cambia de color por CSS; la aguja oscila despacio y gira al pasar el ratón. `img/marca-constelacion*.svg`, `logo-business-match*.svg` y `favicon-constelacion.svg` (simplificado para 16 px y con tema oscuro) regenerados sin fondo.
- `docs/APRENDIZAJES_AGENTES.md`: lo que no hay que volver a investigar, qué modelo para cada tarea y cómo gastar menos tokens.
**Comprobado (Edge con Playwright):** 9 páginas en 1440 y 390: el robot aparece y la inmersión se activa, menú con teclado (foco al abrir, flechas, Escape devuelve el foco, Tab fuera cierra), clic en el robot de la portada abre y clic fuera cierra; consola sin errores ni avisos; sin scroll horizontal; 60 fps durante la transición en empresas, programa (con el sol 3D) y concursos (peor fotograma 17 ms); «reducir movimiento» sin ninguna animación del robot ni del menú; sin JS la mascota no sale y los títulos sí. Contraste medido con script en todas las páginas con la inmersión puesta: todo el texto sobre el fondo ≥ AA (claro ≥ 9:1, enlaces ≥ 7:1, títulos amarillos ≥ 8:1). `php -l` de todo lo tocado, `node --check` del JS, `herramientas/pruebas.php`: 48 OK, 0 fallos. Capturas `docs/proceso/despues/robot_antes_*` y `robot_despues_*` (arriba, robot y menú abierto; también reducido, sin JS y clic en la portada).
**Sin comprobar:** lector de pantalla real, Firefox y Safari (usa `:has()`, `inert`, `overflow: clip` y unidades `cqw`; sin ellos se ve, pero menos cuidado), móvil físico y el PC del centro.
**Decisiones mías (para que Diego las revise):** «unos 2 scrolls» = 240 px; la inmersión se queda puesta hasta cambiar de página (no parpadea al subir y bajar); antes de la inmersión el título no es amarillo entero (amarillo sobre blanco roto da 1,4:1), sino tinta con franja amarilla ancha, y se vuelve amarillo al entrar en el mundo del robot; la fachada real de Santo Ángel no tiene torre ni reloj, así que no se dibujan. Queda para el dueño de `hola.css`: el botón azul con texto amarillo de programa y centros da 4,34:1.

## 03/12/2026 · Claude Code (Sonnet 5.5) · Merge de main, una sola conexión y web lista para /var/www/Grupo8

**Encargo:** (1) mezclar `origin/main` en `rediseno-3d`; (2) preparar la web para http://172.26.10.1:8088/ (raíz `/var/www/Grupo8`, MySQL) con una sola conexión; (3) decir qué subir por FileZilla.
**Qué hizo la IA:** merge con 3 conflictos (el traspaso contaba 2; `origin/main` había avanzado a `0a72b55`). `programa.php`: se queda la agenda de `rediseno-3d`, que ya lleva los 6 actos de Iván en `config.php` y no usa iconos de CDN. `config.php`: se queda la lista de foros verificada (3 de 2025), porque los 6 foros de main son textos de ejemplo sin confirmar. `inscripcion.php`: formulario de David sobre `db()`, con CSRF, `centros.id` y la tabla `inscripciones` también en SQLite (esquema 7; `base_datos.sql` sube a 7). Se borra `bd.php`. `db.php` falla con aviso claro si `config.local.php` existe sin `DB_DSN`, para no caer en silencio a SQLite. `DIR_PRIVADO` (opcional) permite mover las subidas. Plantilla `config.local.example.php` rehecha para el servidor.
**Comprobado:** `php -l`; `herramientas/pruebas.php` 48 OK; web servida desde una carpeta llamada `Grupo8` en la raíz: portada, programa, centros, empresas e inscripción dan 200; formulario con CSRF guarda, sin CSRF rechaza y centro inválido avisa.
**Sin comprobar:** MySQL (no hay servidor local; solo SQLite), la importación de `base_datos.sql` en el servidor y los permisos de escritura de `/var/www`.

## 03/12/2026 · Claude Code (Sonnet 5.5) · Diagnóstico del servidor y web que no se rompe sin base de datos

**Encargo:** `index.php` se cortaba tras el menú en el servidor (error fatal oculto). Diagnóstico temporal, un solo formato de `config.local.php`, SQL para MySQL, portada que cargue aunque falle la BD y revisión de `.gitignore`.
**Qué hizo la IA:** `web/diagnostico.php` (temporal, en `.gitignore`): versión de PHP, extensiones, motor que intenta usar y mensaje de error filtrado (oculta usuario, clave, host y nombre de la base); con `?pagina=index.php` ejecuta esa página y enseña su error fatal. `bd_disponible()` en `lib/db.php`: prueba la conexión una vez, apunta el motivo en `error_log` y no lo enseña. Plan B en `lib/consultas.php` con los datos de archivos (20 centros de `centros_red.php`, programa de `config.php`, categorías de voto); `usuario_actual()` ya no consulta la BD si no está disponible; login, registro y votación muestran un aviso amable. `docs/base_datos_servidor.sql` (copia de `base_datos.sql` sin `CREATE DATABASE`/`USE`). `.gitignore`: `*.sqlite`, `*.db` y `diagnostico.php`.
**Comprobado:** pruebas 48 OK; con la BD inalcanzable (host y usuario inventados) las 12 páginas públicas cargan y el diagnóstico no filtra ni usuario, ni clave ni host; **contra MariaDB 10.4 real**: importación del `.sql` (13 tablas, esquema 7, 20 centros), inscripción guardada, cuenta creada y portada con sesión; con una base vacía el diagnóstico dice que falta importar y la web sigue cargando.
**Sin comprobar:** el servidor del centro (versión de PHP y MySQL, extensiones, permisos) hasta que se suba `diagnostico.php`. No se ha podido reproducir el corte de `index.php` en local, así que su causa real está sin confirmar.

## 03/12/2026 · Claude Code (Sonnet 5.5) · Vídeos de los 4 concursos con Gemini Omni 1.2 Flash y montaje con FFmpeg

**Encargo:** generar con IA los 4 vídeos de concursos (vertical 9:16, 8 s, 720p, voz en off en español de España, sin personas, logos ni marcas) y montarlos para la web.
**Herramientas:** **Gemini Omni 1.2 Flash** (`gemini-omni-1.2-flash`, Interactions API, `v1beta`) para generar; **FFmpeg** (el que trae `imageio-ffmpeg`) para montar; `google-genai` 3.7.0 en `~/.local/veo-venv`. Veo ya no está disponible en AI Studio ni aparece en la lista de modelos de la clave. Scripts: `herramientas/generar_videos_concursos.py` (una llamada por ejecución, sin reintentos automáticos) y `herramientas/montar_videos_concursos.py`.
**Prompts finales** (sin subtítulo en pantalla, porque la web ya lo pone; la voz va dentro del prompt; formato, duración y resolución van como parámetros de la API: `{"type": "video", "aspect_ratio": "9:16", "duration": "8s", "resolution": "720p"}`):
- **pitch:** Isometric toy-style cutaway of a small glass elevator going up a colorful building; inside, a paper-craft character holds a glowing yellow speech bubble. Pastel blue, turquoise and yellow, soft shadows, smooth upward camera. A warm, friendly narrator speaks in Spanish from Spain, saying exactly: "Una frase. Diez segundos. Tu idea tiene que convencer antes de que acabe el ascensor." No on-screen text, no letters, no people, no logos, no brands.
- **detras:** Isometric toy-style design studio in cutaway: a sketch on a desk becomes a finished poster, pencils and paint pots moving by themselves, a small spotlight turns on. Pastel palette with blue and yellow accents, soft light, slow camera orbit. A warm, friendly narrator speaks in Spanish from Spain, saying exactly: "Antes del cartel, hay un boceto. Antes del éxito, hay mucho trabajo que no se ve." No on-screen text, no letters, no people, no logos, no brands.
- **spot:** Isometric toy-style miniature film set: a clapperboard closes, a tiny story plays in three beats on three connected stages (start, change, end), warm yellow light, turquoise sea in the background. Smooth sideways camera. A warm, friendly narrator speaks in Spanish from Spain, saying exactly: "Tres pulsos para contar una historia: empieza, cambia y termina con ganas de más." No on-screen text, no letters, no people, no logos, no brands.
- **socio:** Isometric toy-style map with two small cities, one inland and one by the sea, two golden constellation stars drawing a line toward each other and joining into one bigger star. Pastel blue, turquoise and yellow, soft shadows, slow top-down camera. A warm, friendly narrator speaks in Spanish from Spain, saying exactly: "Zaragoza y Santander, dos ciudades, un mismo reto: encontrar al socio que complete tu idea." No on-screen text, no letters, no people, no logos, no brands.
**Coste real:** 4 vídeos × 46.336 tokens de salida de vídeo (12 $ por millón) más entrada y razonamiento = **2,26 $** (≈ 0,56 $ cada uno; unos 2 € al cambio). Una primera llamada falló con un 404 por la versión de la API y no se cobró. La comprobación de la voz con `gemini-3.5-flash` costó céntimos. Sin reintentos: los cuatro salieron bien a la primera.
**Montaje:** H.264, `-preset veryfast`, CRF 26, `+faststart`, AAC 128 kb/s, volumen normalizado en dos pasadas a -16 LUFS (el de `spot` subió de -25 a -19 dB de media). Salen de 0,53 a 0,83 MB. `spot` empezaba con 0,3 s de silencio: se dejó, no llega a notarse. Pósters: un fotograma elegido a mano de cada vídeo, 540×960.
**Comprobado:** con FFmpeg, 720×1280, 8,1 s, vídeo y audio en los cuatro. La voz se transcribió con un modelo de texto y coincide con la frase del guion, en español de España, en los cuatro. En los fotogramas no hay texto deformado, logos ni caras (en `spot` salen placas con los números 1, 2 y 3, nítidas, y encajan con «tres pulsos»). En local (`http://127.0.0.1:8088/concursos.php`, Chrome): los cuatro se reproducen sin errores, con póster y con la etiqueta «Vídeo generado con IA»; consola limpia. `concursos.php` ahora prefiere el `.mp4` al `.webm` para que los `.webm` de prueba que siguen en el servidor no tapen a los nuevos.
**Sin comprobar:** el sonido a oídas (solo he medido el nivel y transcrito la voz; la calidad real de la voz la tienes que juzgar tú), Firefox y Safari y el móvil físico.
**Nota:** los vídeos llevan marca SynthID invisible (Google). Los `.mp4` no van a git: se suben por FTP.
