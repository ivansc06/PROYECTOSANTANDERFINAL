# Business Match 2027 · Plan para seguir en Claude Code

Grupo 8 (Santander_5x8): Iván, David y Diego. Documento preparado el 01/12/2026 para retomar el trabajo en Claude Code desde
`D:\Proyectos_Importantes\PROYECTOSANTANDERFINAL` (repo `github.com/ivansc06/PROYECTOSANTANDERFINAL`, rama `main`).

Lee primero `CLAUDE.md` y `README.md`. Este archivo dice **qué hemos decidido** y **en qué orden lo hacemos**.

---

## 1. Estado a 01/12/2026

### La carpeta ya está fusionada (pendiente de revisar y hacer commit)

Se ha copiado lo útil de `Proyecto_Santander5x8_LOCAL` en este repositorio. **No hay commit**: Diego revisa con `git status` y `git diff` antes.

| Cambio | Archivos |
|---|---|
| Web actualizada con la versión local más reciente (17/11, posterior al commit de Iván) | `web/hola.css`, `web/index.php`, `web/header.php` |
| Bootstrap JS en local (faltaba) | `web/bootstrap-5.3.8-dist/js/bootstrap.bundle.min.js` |
| Documentación | `docs/solicitud-rediseno-web.pdf`, `docs/guia-feria.html`, `docs/entregas/` |
| Material de referencia (no se publica) | `material/web-anterior/`, `material/img-ejemplo/`, `material/LaSalleBusiness2027.sql` |
| Raíz | `README.md` (reescrito), `CLAUDE.md`, `.gitignore`, `abrir-en-local.bat` (ruta cambiada a `web/`) |

No se copió: la `.git` interna de la carpeta LOCAL, `Guía Feria Business Match.html` (versión antigua de `docs/guia-feria.html`) ni el PDF de la solicitud de la raíz, que estaba duplicado.
**Cuando Diego lo revise, puede borrar `D:\Proyectos_Importantes\Proyecto_Santander5x8_LOCAL`.**

Sobre `docs/entregas/`:
- `Doc_Individual.pdf` es el **primer borrador**. Está basado en la carpeta LOCAL y su apartado de IA **no está validado**.
- `30_11_ParaMandar.pdf` y `30_11_ParaMandar.pptx` son la presentación exportada.
- Antes del commit, decidid si las entregas individuales van al repositorio del grupo o se quedan fuera (añadir `docs/entregas/` a `.gitignore`).

### Problemas conocidos de la web (arreglar en la fase 0)

1. **El servidor del centro muestra la web sin estilos.** Bootstrap se pide a un CDN y `hola.css` no carga (revisar con F12 → Red).
2. **`web/footer.php` aún carga Bootstrap JS desde jsdelivr.** Hay que apuntarlo a `bootstrap-5.3.8-dist/js/bootstrap.bundle.min.js`. Además, comprobad que `header.php` use el CSS local.
3. **`web/centros.txt` solo tiene comentarios.** La página de centros sale vacía y el formulario de inscripción no tiene centros para elegir.
4. **`base_datos.sql` falla.** Hace `CREATE DATABASE proyecto_santander` y luego `USE business_match`.
5. **La web no usa la base de datos todavía.** Lee archivos.

---

## 2. Decisiones tomadas

### 2.1 Dirección visual: **A · Cantábrico**

Maqueta de referencia en el artifact «Business Match · ideas». Idea: Santander y el mar, con mucho blanco. El azul baja del ~70 % actual a un ~10 %.

| Token | Hex | Uso | Proporción |
|---|---|---|---|
| `--blanco-roto` | `#fafaf7` | Fondo principal | ~58 % |
| `--tinta` | `#0e2a3b` | Texto, menú, botón principal | ~20 % |
| `--azul` | `#1f5faf` | Enlaces, detalles, una ola | ~10 % |
| `--turquesa` | `#12b5a5` | Mar, estados positivos, etiquetas | ~7 % |
| `--coral` | `#ff6b4a` | Llamadas a la acción («Inscríbete»), lo urgente | ~5 % |
| `--amarillo` | `#ffd100` | Detalle institucional de La Salle (sol, insignias) | puntual |

- **Letras:** Outfit (títulos, 500/800) e Inter (texto, 400/600). **Alojadas en local** en `web/fonts/` (woff2), porque la red del centro puede no tener internet.
- **Firma gráfica:** olas en SVG al pie de la portada y como separadores entre secciones.
- **Componentes:** botones en píldora, tarjetas blancas con borde fino, contador en cajas blancas y modo oscuro con la misma paleta de noche.
- **Accesibilidad:** contraste AA (el coral sobre blanco solo en textos grandes o botones con texto blanco en negrita), foco visible y `prefers-reduced-motion`.
- La solicitud pide azul y amarillo como colores institucionales, pero también dice que «texto, idioma y colores son a vuestra elección». **Hay que explicar el cambio a Santander** (el jueves vienen a Zaragoza).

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

Objetivo: en cada visita aparece, al azar, uno de los 3 creadores en **pixel art**. Gesticula y habla mientras responde. No es una cara 100 % realista, sino una versión pixel art del gemelo.

| Opción | Cómo funciona | Coste | Funciona sin internet |
|---|---|---|---|
| **1. Gemelo pixelado (recomendada para la parte visual)** | Se generan en HeyGen clips cortos de cada gemelo: saludo, reposo y 10–15 respuestas frecuentes. En la web, un `<canvas>` dibuja el vídeo a baja resolución (unos 64×64), lo reduce a la paleta Cantábrico y lo amplía con `image-rendering: pixelated`. | Plan gratis o un mes de Creator | **Sí**, con las respuestas pregrabadas |
| 2. Sprite pixel art propio | A partir de la foto de cada uno (con su permiso) se dibuja un sprite con fotogramas de boca y ojos. La boca se mueve según el volumen del audio (Web Audio API). Voz con la síntesis del navegador o audios pregrabados. | Gratis | Sí |
| 3. LiveAvatar en directo | Conversación en tiempo real. El plan gratis solo da avatares públicos, 10 créditos y sesiones de 2 min con marca de agua; los avatares propios necesitan el plan Essential (99 $/mes). Admite avatares hechos a partir de una imagen, así que podría ser una imagen pixel art. | 99 $ un mes, o gratis con un avatar público | No |

Plan propuesto:
- **Opción 1** para la cara (pregrabada y pixelada) y **opción 2** como reserva para respuestas libres.
- **Opción 3** solo como **demo en directo** durante la defensa, con un avatar público o un mes de pago si el grupo lo decide.
- **Cerebro del asistente:** n8n con Claude Haiku, como en Estudio DAM. El *webhook* responde con texto y, si hay un clip pregrabado que encaja, su identificador. Contexto: los datos de `config.php` y de la BBDD (centros, programa y FAQ).
- **Sin internet:** se muestran solo las preguntas frecuentes con sus clips.
- Avisos obligatorios: «Estás hablando con un asistente de IA» y, en cada avatar, «Avatar generado con IA a partir de [nombre], con su consentimiento».

**D) «Cómo se hizo».** Un vídeo o diapositivas con el proceso (guion → grabación → consentimiento → gemelo → pixelado → integración). Es lo que demuestra dominio de la IA en la defensa.

---

## 3. Hoja de ruta

| Fase | Qué | Responsable | Listo cuando… |
|---|---|---|---|
| **0 · Esta semana** | Revisar la fusión y hacer commit; arreglar Bootstrap local (CSS y JS) y que `hola.css` cargue en el servidor; corregir `USE` en `base_datos.sql`; cerrar la **documentación individual antes del viernes** | Todos (Diego revisa) | La web se ve con estilos en http://172.26.10.1:8088/web/ |
| **1 · Diseño Cantábrico** | Tokens CSS, fuentes locales, componentes, olas SVG, modo oscuro; nueva portada, centros, programa, foros y reels | Diego | Las 6 páginas con el nuevo estilo, AA y bien en el móvil |
| **2 · Experiencia** | Agenda `.ics`, «ahora en directo», buscador y filtros, PWA, pasaporte | Diego e Iván | Funciona sin internet en el centro |
| **3 · Datos y gestión** | Esquema MySQL ampliado (proyectos, votos, reservas, usuarios admin), PDO, panel admin, escaparate con votos, reservas 1:1, Haz tu match | David e Iván | CRUD completo y datos de ejemplo marcados |
| **4 · IA** | Gemelos HeyGen, guiones, vídeos por sección, asistente pixel art (opciones 1 y 2), n8n, subtítulos | Diego, con Iván y David en sus vídeos | 6 vídeos etiquetados y asistente con FAQ sin internet |
| **5 · Equipo Santander** | Fotos, roles y, si quieren, avatares de los 3 de Marketing | Todos, tras el jueves | Con su permiso por escrito |
| **6 · Defensa** | «Cómo se hizo», demo LiveAvatar, registro de IA, presentación | Todos | Ensayo cronometrado |

---

## 4. Normas de trabajo con IA

- **Cada uno entiende y sabe explicar lo que firma.** Si Claude Code propone código, se lee, se comenta y se prueba antes del commit. `CLAUDE.md`: «Diego hace el trabajo; Claude guía, explica y revisa».
- **Commits pequeños**, con mensaje claro y con el nombre de quien lo hace. El historial tiene que reflejar el reparto real.
- **`docs/registro-ia.md`**: fecha, herramienta, para qué y qué cambió la persona. Es la respuesta honesta a «¿qué hizo la IA?».
- **Nada de claves en el repo:** API keys, URL de *webhooks* y contraseñas de BBDD van en `web/config.local.php` (en `.gitignore`).
- **Sin datos personales en git:** `inscripciones.*` ya está en `.gitignore`. Las fotos y vídeos del equipo solo con permiso.
- **Etiquetado:** todo vídeo o voz generados con IA que parezcan reales llevan un aviso visible. El artículo 50 del AI Act obliga a avisar de los *deepfakes* desde agosto de 2026.
- **Offline primero:** todo lo esencial funciona sin internet en el servidor del centro. Lo que necesite conexión tiene plan B.

---

## 5. Preguntas abiertas

1. ¿El servidor 172.26.10.1 tiene **MySQL** y **salida a internet**? Hay que preguntarlo al profesor antes de la fase 3 y del asistente.
2. ¿Qué opina el profesor del uso de avatares de IA y del registro de IA? Mejor saberlo antes de la defensa.
3. ¿Aceptan los 3 de Santander el cambio de paleta y aparecer en la web? Se les pregunta el jueves en Zaragoza.
4. ¿Presupuesto? Un mes de HeyGen Creator (29 $) y LiveAvatar Essential (99 $) son opcionales.
5. ¿Las entregas individuales van al repo del grupo o se quedan fuera?

---

## 6. Para arrancar en Claude Code

Abre la terminal en `D:\Proyectos_Importantes\PROYECTOSANTANDERFINAL`, ejecuta `claude` y empieza con algo así:

> Lee CLAUDE.md, README.md y docs/PLAN_CLAUDE_CODE.md. Estamos en la fase 0. Enséñame con `git status` y `git diff --stat` lo que se fusionó desde la carpeta LOCAL y explícame cada cambio antes de hacer nada. No hagas commit: lo hago yo.

Después, para la fase 1:

> Fase 1 del plan: quiero montar los tokens de la paleta Cantábrico en hola.css. Explícame primero cómo lo vas a organizar y guíame para que lo escriba yo bloque a bloque.
