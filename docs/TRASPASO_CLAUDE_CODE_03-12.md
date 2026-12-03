# Traspaso a Claude Code · 03/12/2026

Proyecto: III Feria Virtual La Salle Business Match 2027 · Grupo 8 (Iván, David y Diego).
Repo local: `D:\Proyectos_Importantes\PROYECTOSANTANDERFINAL` · GitHub: `ivansc06/PROYECTOSANTANDERFINAL`.
Lee también `CLAUDE.md`, `docs/PLAN_CLAUDE_CODE.md`, `docs/INVESTIGACION_FERIA_CODEX.md` y `docs/registro-ia.md`.

Reglas de siempre:
- Antes de cada bloque, explica en pocas líneas qué vas a hacer.
- **No hagas commit ni push sin enseñar el diff y que Diego diga que sí.**
- Nada de CDN, ni claves, caras o vídeos en git.
- Solo contenido confirmado por la organización; lo provisional se marca como `EJEMPLO` o `PENDIENTE`.

---

## 1. Estado de git (comprobado el 03/12 a las 00:30)

Las dos ramas se han separado a partir de `19c4cf3` (02/12, 09:13):

```
main:        19c4cf3 ── 51142e9 (David, 19:50) ── bf4b472 (Iván, 20:13)
rediseno-3d: 19c4cf3 ── c7e4b8d (Diego, 17:56: todo el rediseño, 188 archivos)
```

- **Diego tiene abierta la rama `rediseno-3d`.** Por eso no ve los cambios de sus compañeros.
- **Iván y David han trabajado en `main`,** que **no** tiene el rediseño de Diego.
- Commits de los compañeros:
  - `51142e9` David, «Conectar formulario de inscripción a MySQL»: `web/bd.php` (nuevo) y `web/inscripcion.php` reescrito con PDO.
  - `bf4b472` Iván, «Cambios»:
    - `web/programa.php`: programa vertical con iconos y los 6 actos de la referencia en inglés ya traducidos.
    - `web/config.php`: foros con imágenes nuevas.
    - `web/hola.css`: estilos `.pv-*`.
    - `web/img/avatar/ivan.png` nuevo.
    - 6 PNG de foros (`Conferencia.png`, `charla.png`, `mesa-redonda.png`, `networkin.png`, `presentacion.png` y `taller.png`).

## 2. Primer paso: traer el trabajo de main a rediseno-3d

En la terminal del repo, con Diego delante:

```
git status                      # que no haya cambios sin guardar
git fetch origin
git switch rediseno-3d
git merge origin/main
```

He hecho la prueba en una copia: **solo hay 2 conflictos.** `hola.css`, `config.php` e `ivan.png` se unen solos.

### Conflicto 1 · `web/inscripcion.php`

- En `rediseno-3d` solo redirige a `registro.php` (registro de visitantes nuevo, con `lib/db.php`, sesiones y CSRF).
- David lo convierte en un formulario que guarda en la tabla `inscripciones` con su `web/bd.php`.
- **Propuesta:** mantener las dos cosas.
  - `registro.php` sigue siendo la cuenta de visitante (necesaria para votar).
  - El formulario de David se conserva para inscribirse en un centro, pero conectado con `db()` de `web/lib/db.php` y con CSRF.
  - La tabla `inscripciones` ya está en `base_datos.sql` y en `lib/esquema.php`: comprobar que las columnas coinciden (`nombre_completo`, `email`, `id_centro`).
  - Que el trabajo de David quede reconocido en el commit.
- **Choque importante:** las dos conexiones usan **el mismo archivo `config.local.php` con formatos distintos.**
  - `bd.php` espera que devuelva un array (`host`, `port`, `database`, `user`, `password`).
  - `lib/db.php` espera las constantes `DB_DSN`, `DB_USUARIO` y `DB_CLAVE`.
  - Hay que dejar **una sola conexión** (`lib/db.php`) y avisar a David.

### Conflicto 2 · `web/programa.php`

- En `rediseno-3d` está la agenda funcional del PDF (bloques, sala de Meet, «Añadir a mi agenda» `.ics`, Google y Outlook, «En emisión» o «Finalizada»).
- Iván hace una lista vertical más visual, con los 6 actos traducidos de la referencia en inglés:
  - 10:00 Bienvenida y conferencia inaugural
  - 11:15 Mesa redonda: innovación
  - 13:00 Demostración de proyectos
  - 14:30 Sesión de networking
  - 16:00 Taller de habilidades
  - 17:30 Clausura y premios
- **Propuesta:** quedarse con la lógica de la agenda y meter el **contenido de Iván** (sus 6 actos, en `config.php` o en la BBDD) y su estilo de tarjetas. Más adelante, todo esto se convierte en el mapa del punto 4.5.
- **El programa de Iván carga iconos de un CDN** (`cdn.jsdelivr.net/.../tabler-icons`). Eso rompe la regla de «nada de CDN», porque la red del centro puede no tener internet: hay que cambiarlos por SVG locales.

### Otras cosas que llegan de main y hay que arreglar

- `config.php` pide `conferencia.png`, pero el archivo es `Conferencia.png`. En el servidor (Linux) **la imagen no saldrá**: renombrar a minúsculas.
- Los 6 PNG pesan unos 1,7 MB cada uno (unos 10 MB en total): pasarlos a WebP de unos 150 KB.
- En el `hola.css` de Iván, `programa-v { … }` no lleva punto: debería ser `.programa-v`.

Al acabar: ejecutar `herramientas/pruebas.php`, arrancar la web (`C:\xampp\php\php.exe -S 127.0.0.1:8088 -t web`) y hacer capturas de escritorio y móvil. Después, el commit de merge (con el visto bueno de Diego) y el push de `rediseno-3d`.
**Pendiente de decidir con el grupo:** cuándo se une `rediseno-3d` a `main`, para que Iván y David trabajen ya sobre el rediseño y no vuelva a pasar esto.

---

## 3. Material nuevo de la organización

- `material/Solicitud de Desarrollo y Mejoras Web – III Feria Virtual La Salle Business Match 2027 (1) (1).pdf` (3 páginas):
  - **Fecha de la feria: 3 de febrero de 2027.** Dos botones grandes: «Inscribirse como visitante» y «Entrar a ver las empresas».
  - **Programa:** bloques horarios (inauguración, conferencias centrales y clausura), botón de videollamada (Meet o Teams), «Añadir a mi agenda» y aviso de «En emisión» o «Finalizada».
  - **Directorio de empresas simuladas:** tarjetas con buscador y botón «Entrar al stand (sala virtual)».
  - **Concursos:** vídeos verticales de 30 s como máximo que se ven dentro de la web, en 4 categorías:
    - Pitch Comercial (#PitchLSBM2026, premio a la viralidad).
    - Detrás de las Cámaras (#BehindLSBM2026, jurado).
    - Spot Comercial (#SpotLSBM2026, jurado).
    - Recomienda a tu Socio (#SocioLSBM2026, jurado).
    - En el pie, enlace a **@FeriaLSBM** (Instagram y TikTok).
  - **Red de colegios:** panel navegable con escudos. Al pulsar un escudo se filtran sus empresas. En el ejemplo salen La Salle Zaragoza, La Salle Gràcia, La Salle Mollerussa, La Salle Cantabria y «Ver todos».
- `docs/solicitud-rediseno-web.pdf`, página 3: programa de referencia en inglés («VIRTUAL FAIR 2024: PROGRAM SCHEDULE»). Iván ya lo ha traducido (ver arriba).
- `material/imagenesInterfaz/`: fotos de referencia para los fondos (fachada de Santo Ángel de día y de noche, pabellones de feria con stands y moqueta naranja, un aula).
- `material/WhatsApp Image 2026-12-02 at 09.40.17.jpeg`: hoja de gestos en pixel art de un avatar.

---

## 4. Encargo de Diego del 02/12 (pendiente; se paró antes de empezar)

### 4.1 Coral en «Inscríbete» y «¿Te ayudo?» — causa encontrada

`hola.css` define bien el coral (`.inscribete` y `.asistente .asistente-abrir`), pero más abajo hay un bloque que lo pisa:

```
/* turquesa y coral solo mínimos: contador, botones y asistente pasan a azul y amarillo */
.inscribete { background: var(--amarillo); ... }
.asistente .asistente-abrir { background: var(--amarillo); ... }
```

Va después, así que gana. **Arreglo:** quitar esas dos reglas de ese bloque, o volver a ponerlas en coral, con texto tinta (contraste AA 5,3:1; el blanco sobre coral no cumple). Comprobar después del merge, porque Iván también ha tocado `hola.css`.

### 4.2 Menos blanco, más profesional

- La organización solo exige que aparezcan sus colores; hay libertad total de diseño. Diego quiere la máxima innovación.
- Usar las fotos de `material/imagenesInterfaz/` como fondos: fachada de Santo Ángel en la portada (versión noche para el modo oscuro) y pabellones de feria en empresas y concursos. Con capas de color de la paleta, desenfoque o *parallax*.
- Optimizarlas a WebP en `web/img/fondos/`.

### 4.3 Logo de Business Match

- Tecnológico, con estrellas y la historia del centro: la estrella de La Salle y Santo Ángel.
- Varias alternativas. Líneas propuestas (Diego no llegó a elegir):
  - Estrella-constelación (red que une centros y empresas).
  - Estrella-circuito.
  - Monograma LSBM con estrella.
  - Dos mitades de estrella que hacen «match».
- **Diego pidió hacerlo con ElevenLabs.** Ese conector está en el chat de claude.ai, no en Claude Code: o se generan allí y se copian a `material/logo/`, o se hace aquí una versión SVG propia.

### 4.4 Centros: 20, con tarjeta completa

- **Qué centros:** los La Salle de España hasta 20. Supuesto por defecto: los del PDF primero (Zaragoza / Santo Ángel, Gràcia, Mollerussa, Cantabria) y después otros La Salle con FP. **Confirmar con Diego** (no respondió a la pregunta).
- **Cada tarjeta:** imagen del centro, nombre, ubicación y una descripción breve con los grados que imparten (verificados en la web oficial de cada centro, con la fuente apuntada).
- **Arriba a la derecha:** un **escudo icónico de su ciudad**. Si hay varios centros en la misma provincia, emblemas distintos pero de la misma familia. Ya existe `herramientas/generar_emblemas.php` y `web/img/emblemas/ejemplo-XX.svg`: reutilizarlos.
- **Imagen:** como las fotos de sus webs no se pueden descargar sin permiso, supuesto por defecto: ilustración vectorial propia por centro (gratis), o un hueco para que Diego meta fotos en `web/img/centros/`.

### 4.5 Programa como mapa del tesoro tecnológico

- Un mapa del tesoro (estilo aventura, **sin personajes, logos ni símbolos de One Piece**, que es una marca registrada) con aspecto tecnológico: rejilla holográfica, pistas de circuito y una rosa de los vientos con la estrella.
- Cada acto del programa es un punto del mapa en el que **se puede hacer zoom** (rueda, pellizco y botones).
- Botón **«Iniciar recorrido»**: un robot recorre la línea temporal y se para en cada acto.
- Se conservan las funciones del PDF (sala, `.ics`, estado en directo) y una versión en lista para el móvil, para quien no tenga JS y para `prefers-reduced-motion`.
- GSAP ya está en `web/vendor/`.

### 4.6 Concursos: vídeos generados con IA

- Quitar los vídeos de prueba.
- Poner vídeos de IA sobre todo de concursos que patrocinan **La Salle Santo Ángel (Zaragoza)** y **La Salle Santander**: investigar en sus webs (`https://lasallesantoangel.es/` y `https://lasallesantander.es/`).
- Usar las 4 categorías del PDF.
- Supuesto por defecto: 4 vídeos, uno por concurso, verticales y cortos.
- Generarlos con ElevenLabs desde claude.ai (gasta créditos) y copiarlos a `web/videos/concursos/`. **Ojo:** `.gitignore` excluye los `*.mp4`, así que estos se subirán al servidor por FTP.
- Etiqueta visible: «Vídeo generado con IA».

**Prioridad sugerida:** 1 merge → 4.1 → 4.2 → 4.4 → 4.5 → 4.6 → 4.3. Después de cada uno: capturas, registro en `docs/registro-ia.md` y diff para Diego.
