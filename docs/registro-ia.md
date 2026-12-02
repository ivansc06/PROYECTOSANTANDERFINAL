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
