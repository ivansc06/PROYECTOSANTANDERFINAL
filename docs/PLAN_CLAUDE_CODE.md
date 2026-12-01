# Business Match 2027 · Plan para seguir en Claude Code

Grupo 8 (Santander_5x8): Iván, David y Diego. Documento preparado el 01/12/2026 para retomar el trabajo en Claude Code desde
`D:\Proyectos_Importantes\PROYECTOSANTANDERFINAL` (repo `github.com/ivansc06/PROYECTOSANTANDERFINAL`, rama `main`).

Lee primero `CLAUDE.md` y `README.md`. Este archivo dice **qué hemos decidido** y **en qué orden lo hacemos**.

---

## 1. Estado a 01/12/2026

| Qué | Estado |
|---|---|
| Fusión de la carpeta LOCAL | Revisada y subida (commit «Cambios (01/12)»). `Proyecto_Santander5x8_LOCAL` se puede borrar si aún existe. |
| Fase 0 · base técnica | Hecha en local, **falta commit**: `footer.php` carga el JS de Bootstrap en local y `base_datos.sql` ya usa `USE proyecto_santander`. |
| Fase 1 · diseño Cantábrico | **En curso**: fuentes descargadas en `web/fuentes/` y variables nuevas en el `:root` de `hola.css`. |
| Documento del grupo | `docs/entregas/Rediseno_web_BusinessMatch2027_G8.pdf` (y su `.pptx` editable). |
| Documentación individual | `docs/entregas/Doc_Individual/` (una carpeta por persona). |

### Problemas que siguen abiertos

1. **`web/centros.txt` solo tiene comentarios.** La página de centros sale vacía y el formulario de inscripción no tiene centros para elegir.
2. **La web no usa la base de datos todavía.** Lee archivos.
3. **Falta comprobar en el centro** que el servidor cargue los estilos ahora que Bootstrap va en local (F12 → Red).

---

## 2. Decisiones tomadas

### 2.1 Dirección visual: **A · Cantábrico**

Documento de referencia: `docs/entregas/Rediseno_web_BusinessMatch2027_G8.pdf`. Idea: Santander y el mar, con mucho blanco. El azul baja del ~70 % actual a un ~10 %.

| Token | Hex | Uso | Proporción |
|---|---|---|---|
| `--blanco-roto` | `#fafaf7` | Fondo principal | ~58 % |
| `--tinta` | `#0e2a3b` | Texto, menú, botón principal | ~20 % |
| `--azul` | `#1f5faf` | Enlaces, detalles, una ola | ~10 % |
| `--turquesa` | `#12b5a5` | Mar, estados positivos, etiquetas | ~7 % |
| `--coral` | `#ff6b4a` | Llamadas a la acción («Inscríbete»), lo urgente | ~5 % |
| `--amarillo` | `#ffd100` | Detalle institucional de La Salle (sol, insignias) | puntual |

- **Letras:** Outfit (títulos, 500/800) e Inter (texto, 400/600). **Alojadas en local** en `web/fuentes/` (woff2), porque la red del centro puede no tener internet.
- **Firma gráfica:** olas en SVG al pie de la portada y como separadores entre secciones.
- **Componentes:** botones en píldora, tarjetas blancas con borde fino, contador en cajas blancas y modo oscuro con la misma paleta de noche.
- **Accesibilidad:** contraste AA. Sobre coral, texto tinta (5,3:1); el blanco no cumple (2,8:1). El turquesa no sirve para texto sobre blanco (2,5:1). Foco visible y `prefers-reduced-motion`.
- La solicitud pide azul y amarillo como colores institucionales, pero también dice que «texto, idioma y colores son a vuestra elección». **Hay que explicar el cambio a Santander** (el jueves vienen a Zaragoza).
- **Migración en `hola.css`:** `--azul` y `--amarillo` cambian de valor; las variables antiguas (`--azul-oscuro`, `--gris`, `--borde`…) se quedan hasta que ningún `var()` las use. El botón principal usa `--accion: var(--tinta)` y `--accion-hover: var(--azul)`; el coral, para «Inscríbete».

### 2.2 Funciones elegidas (los cuatro bloques)

**Experiencia**
- **Mi agenda:** marcar actividades favoritas (localStorage) y descargarlas en `.ics`.
- **«Ahora en directo»:** cuando llega la fecha, el contador muestra la actividad en curso según `config.php`.
- **Buscador y filtros de centros:** por ciudad, sector y estudios, sin recargar.
- **PWA instalable:** `manifest.webmanifest` y un *service worker* que guarda en caché las páginas, CSS, JS, fuentes y vídeos.
- **Modo oscuro y accesibilidad.**
- **Opcional:** español e inglés; mapa de centros (Leaflet), que necesita internet y lleva plan B con la lista.

**Business Match real**
- **Haz tu match:** 3 preguntas (intereses, sector, qué buscas) y sugerencia de centros o proyectos afines, con una puntuación por etiquetas.
- **Escaparate de proyectos:** fichas por centro con votación del público (un voto por dispositivo y por proyecto, guardado en la base de datos).
- **Pasaporte:** sellos al visitar centros, foros y reels, con insignias guardadas en localStorage.

**Gestión con BBDD (David e Iván)**
- **Panel de administración:** login con `password_hash` y sesiones, y CRUD de centros, programa, foros, reels y proyectos. Sustituye a `centros.txt` y a los arrays de `config.php`.
- **Reservas 1:1:** huecos de 15 minutos por centro, sin solapes (restricción `UNIQUE`).
- PHP con **PDO y consultas preparadas**, la contraseña de la BBDD en `web/config.local.php` (en `.gitignore`) y un `config.local.example.php` con la plantilla.

**IA en la web**
- **Asistente «Pregunta a Business Match» con avatar pixel art** (detalle en el punto 2.3).
- Subtítulos `.vtt` en reels y vídeos, y versión en inglés con la traducción de HeyGen.
- **Registro de uso de la IA** en `docs/registro-ia.md`.

### 2.3 Vídeos y avatares con IA

**A) Vídeo real del equipo.** Sección «Equipo» con foto y un vídeo corto real. Está pensada para 6 personas: nosotros 3 y los 3 del equipo de Marketing de Santander. **Por ahora solo salimos nosotros 3.** El jueves se les pide permiso (nombre, foto, rol y, si quieren, avatar) y se añaden después.

**B) Un avatar por sección (HeyGen).**
- Cada uno crea **su propio gemelo digital en su propia cuenta**: 2–5 min de vídeo y un vídeo de consentimiento grabado en directo (webcam o móvil).
- Plan gratis: 1 gemelo por cuenta y 3 vídeos al mes de hasta 1 min, a 720p y con marca de agua. Con las 3 cuentas salen 9 vídeos al mes. Si queréis 1080p sin marca, un mes de Creator (29 $).
- Guiones de 30–45 s escritos por nosotros y guardados en `docs/guiones/`:
  - Diego: Inicio, Programa y Reels.
  - Iván: Centros e Inscripción.
  - David: Foros y Proyectos.
- Los `.mp4` (720p, comprimidos con ffmpeg) van en `web/videos/`, con subtítulos `.vtt`. **Nunca se cargan desde internet.**

**C) Asistente con cara pixel art (la idea estrella).**

Objetivo: en cada visita aparece, al azar, uno de los 3 creadores en **pixel art**, parecido a cada uno de nosotros. Gesticula y habla mientras responde.

- **Gestos:** se toman de nuestros vídeos de HeyGen (saludo, reposo y respuestas frecuentes) y se pasan a pixel art con la paleta Cantábrico, por ejemplo con un `<canvas>` a baja resolución e `image-rendering: pixelated`.
- **Actitudes:** saluda, escucha, piensa y responde.
- **Respuestas pregrabadas:** el visitante elige una pregunta frecuente y el avatar contesta con su clip.
- **Sin llamadas a ninguna API en tiempo real** (descartados LiveAvatar y n8n): todo va dentro de la web y funciona sin internet.
- Avisos obligatorios: «Estás hablando con un asistente de IA» y, en cada avatar, «Avatar generado con IA a partir de [nombre], con su consentimiento».

**D) «Cómo se hizo».** Un vídeo o diapositivas con el proceso (guion → grabación → consentimiento → gemelo → pixelado → integración). Es lo que demuestra dominio de la IA en la defensa.

---

## 3. Hoja de ruta

| Fase | Qué | Responsable | Listo cuando… |
|---|---|---|---|
| **0 · Base técnica** | Bootstrap CSS y JS en local y `USE` corregido en `base_datos.sql`. **Hecho en local; falta commit** | Todos (Diego revisa) | La web se ve con estilos en http://172.26.10.1:8088/web/ |
| **1 · Diseño Cantábrico** | Tokens CSS, fuentes locales, componentes, olas SVG, modo oscuro; nueva portada, centros, programa, foros y reels | Diego | Las 6 páginas con el nuevo estilo, AA y bien en el móvil |
| **2 · Experiencia** | Agenda `.ics`, «ahora en directo», buscador y filtros, PWA, pasaporte | Diego e Iván | Funciona sin internet en el centro |
| **3 · Datos y gestión** | Esquema MySQL ampliado (proyectos, votos, reservas, usuarios admin), PDO, panel admin, escaparate con votos, reservas 1:1, Haz tu match | David e Iván | CRUD completo y datos de ejemplo marcados |
| **4 · IA** | Gemelos HeyGen, guiones, vídeos por sección, asistente pixel art con actitudes y respuestas pregrabadas, subtítulos y avisos | Diego, con Iván y David en sus vídeos | 6 vídeos etiquetados y asistente con FAQ sin internet |etiquetados y asistente con FAQ sin internet |
| **5 · Equipo Santander** | Fotos, roles y, si quieren, avatares de los 3 de Marketing | Todos, tras el jueves | Con su permiso por escrito |
| **6 · Defensa** | «Cómo se hizo», registro de IA, presentación | Todos | Ensayo cronometrado |

---

## 4. Normas de trabajo con IA

- **Cada uno entiende y sabe explicar lo que firma.** Si Claude Code propone código, se lee, se comenta y se prueba antes del commit. `CLAUDE.md`: «Diego hace el trabajo; Claude guía, explica y revisa».
- **Commits pequeños**, con mensaje claro y con el nombre de quien lo hace. El historial tiene que reflejar el reparto real.
- **`docs/registro-ia.md`**: fecha, herramienta, para qué y qué cambió la persona. Es la respuesta honesta a «¿qué hizo la IA?».
- **Nada de claves en el repo:** la contraseña de la BBDD va en `web/config.local.php` (en `.gitignore`).
- **Sin datos personales en git:** `inscripciones.*` ya está en `.gitignore`. Las fotos y vídeos del equipo solo con permiso.
- **Etiquetado:** todo vídeo o voz generados con IA que parezcan reales llevan un aviso visible. El artículo 50 del AI Act obliga a avisar de los *deepfakes* desde agosto de 2026.
- **Offline primero:** todo lo esencial funciona sin internet en el servidor del centro. Lo que necesite conexión tiene plan B.

---

## 5. Preguntas abiertas

1. ¿El servidor 172.26.10.1 tiene **MySQL**? Hay que preguntarlo al profesor antes de la fase 3.
2. ¿Qué opina el profesor del uso de avatares de IA y del registro de IA? Mejor saberlo antes de la defensa.
3. ¿Aceptan los 3 de Santander el cambio de paleta y aparecer en la web? Se les pregunta el jueves en Zaragoza.
4. ¿Presupuesto? Un mes de HeyGen Creator (29 $) es opcional, solo si queremos 1080p sin marca de agua.
5. ¿Las entregas individuales van al repo del grupo o se quedan fuera?

---

## 6. Para arrancar en Claude Code

Abre la terminal en `D:\Proyectos_Importantes\PROYECTOSANTANDERFINAL`, ejecuta `claude` y empieza con algo así:

> Lee CLAUDE.md, README.md y docs/PLAN_CLAUDE_CODE.md. Estamos en la fase 1. Ya tengo las variables de la paleta Cantábrico en el `:root` de hola.css: revísalas y guíame para usarlas en el header y los botones. Explícame cada paso antes de hacerlo; lo escribo yo y no hagas commit.
