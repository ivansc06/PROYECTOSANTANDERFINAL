# Business Match 2027 · Plan v2: una web que impresione, hecha con IA

Grupo 8 (Santander_5x8): Iván, David y Diego. Versión del 02/12/2026. Sustituye al plan del 01/12, que sigue en el historial de git.
Repo: `D:\Proyectos_Importantes\PROYECTOSANTANDERFINAL` (`github.com/ivansc06/PROYECTOSANTANDERFINAL`).

**Qué cambia:** el proyecto ya no consiste en aprender a hacer la web a mano. Consiste en demostrar **quién usa mejor la IA**.
Otros grupos tienen modelos 3D interactivos, cursores con la estrella de La Salle y efectos muy cuidados, todo hecho con IA.
Nuestra web tiene que estar a ese nivel o por encima, y tenemos que poder enseñar **cómo** lo hemos conseguido.

---

## 1. Lo que no cambia (restricciones)

- **Los 7 puntos de la solicitud de Santander** (`docs/solicitud-rediseno-web.pdf`) se siguen cumpliendo.
- **Solo contenido confirmado por la organización.** Si falta un dato, se marca como pendiente; no se inventa.
- **Todo en local, nada de CDN.** La red del centro puede no tener internet. Librerías, fuentes, modelos 3D y texturas van dentro de `web/`.
- **El servidor solo sirve PHP y archivos.** No hay Node en el servidor: si algún día usamos un paso de compilación, se sube el resultado. Por defecto, **sin compilación**: módulos ES con `importmap`.
- **La web vive en `/web/`** (http://172.26.10.1:8088/web/). Rutas siempre relativas. Se sube por FTP con FileZilla, solo desde la red del centro.
- **El repo es público:** nada de claves, caras, vídeos ni datos personales. `material/videos`, `material/audios`, `*.mp4` e `inscripciones.*` ya están en `.gitignore`.
- **Repo compartido:** se trabaja en la rama `rediseno-3d`. Diego revisa cada cambio antes del commit y decide cuándo pasa a `main`.
- **Avisos de IA:** todo avatar o voz generados con IA llevan un aviso visible (AI Act, art. 50).

---

## 2. Estado a 02/12/2026

| Qué | Estado |
|---|---|
| Base técnica (Bootstrap CSS y JS en local, `USE` de la BBDD) | Hecho y con commit |
| Paleta Cantábrico, Outfit e Inter en local (`hola.css`, `web/fuentes/`) | Hecho en local |
| Asistente pixel art (`web/asistente.js`): 3 avatares, audios por persona, respuestas pregrabadas y boca sincronizada con el audio | Funciona en local |
| Servidor | Actualizado el 02/12 a las 08:27, pero le faltan el `asistente.js` y el `config.php` nuevos, `audios/ivan`, `audios/david` y los avatares de Iván y David. Su `centros.txt` no coincide con el local |
| Base de datos | `base_datos.sql` listo; la web aún lee archivos. Falta saber si el servidor tiene MySQL |

---

## 3. Dirección visual: «Cantábrico 3D»

Se mantiene la paleta (fondo `#fafaf7`, tinta `#0e2a3b`, azul `#1f5faf`, turquesa `#12b5a5`, coral `#ff6b4a`, amarillo `#ffd100`), con Outfit para títulos e Inter para texto.
Lo nuevo es el **movimiento y la profundidad**: el mar Cantábrico como escena viva y la estrella de La Salle como firma.

- **Firma:** la estrella de La Salle (cursor, 3D de la portada, sellos del pasaporte). Se usa **el archivo oficial** que nos dé la organización (SVG). No se redibuja de memoria.
- **Movimiento con intención:** cada animación explica algo (llegar a una sección, contar, destacar). Nada de efectos sueltos.
- **Contraste AA**, foco visible y versión tranquila con `prefers-reduced-motion`.

---

## 4. Funciones «wow», por prioridad

**P1 · Imprescindibles**
1. **Portada 3D interactiva (three.js):** la estrella de La Salle en 3D, extruida desde el SVG oficial, flotando sobre un mar con *shader* de olas. Reacciona al ratón y al scroll. Si no hay WebGL o se pide menos movimiento: imagen estática.
2. **Cursor con la estrella:** cursor propio con un seguidor suave y una pequeña estela. Crece sobre enlaces y botones. Solo con ratón; en pantallas táctiles y con teclado se usa el normal.
3. **Scroll con historia (GSAP ScrollTrigger y Lenis):** las secciones entran con ritmo, los números cuentan y el contador se monta al llegar.
4. **Transiciones entre páginas** con la View Transitions API (entre documentos), con alternativa si el navegador no la tiene.
5. **Tarjetas de centros** con inclinación 3D, brillo que sigue al ratón y filtros animados (GSAP Flip).
6. **Asistente pixel art integrado** en el nuevo diseño: entrada animada, bocadillo con el texto escribiéndose y el aviso «Avatar generado con IA».

**P2 · Si da tiempo**
- **Globo o mapa 3D de centros** con marcadores de los centros confirmados (`centros.txt`).
- Botones magnéticos y microinteracciones; sonido opcional, apagado por defecto.
- Modo oscuro «noche en el Cantábrico».
- Pasaporte con sellos (estrellas) y «Haz tu match» (3 preguntas).

**P3 · Con base de datos** (solo si el servidor tiene MySQL): panel de administración, reservas 1:1 de 15 min y votos del escaparate. PDO, consultas preparadas, claves en `web/config.local.php`.

---

## 5. Base técnica

- **Librerías en `web/vendor/`**, con la versión fijada y su licencia al lado:
  - three.js (MIT)
  - GSAP con ScrollTrigger y Flip: gratis, plugins incluidos, con la licencia estándar de Webflow
  - Lenis (MIT)
- **Módulos ES con `importmap`** en `header.php`. Un JS por función en `web/js/` (`cursor.js`, `escena-portada.js`, `scroll.js`…).
- **Modelos 3D:** glTF/GLB comprimidos, en `web/modelos/`. Si hace falta, decodificador en local.
- **Presupuesto de rendimiento:**
  - Portada por debajo de 3 MB (sin contar vídeos).
  - 60 fps en un portátil del centro.
  - La escena 3D se carga después del contenido y se pausa si la pestaña no se ve o la escena sale de pantalla.
- **El contenido va en HTML, no dentro del canvas:** buscadores, lectores de pantalla y el móvil lo tienen que ver.
- **Pruebas visuales:** capturas de escritorio y móvil, antes y después de cada cambio, en `docs/proceso/`.

---

## 6. Equipo de agentes

Usamos **los mismos subagentes de Aria** que ya están configurados en Claude Code (`~/.claude/agents/`: `rapido`, `normal` y `experto`). Antes de empezar, se comprueba con `/agents` cuáles hay. No se crean agentes nuevos sin preguntar.

| Trabajo | Agente |
|---|---|
| Buscar en el código, renombrar, tareas mecánicas, documentación | `rapido` |
| Maquetación, CSS, JS de interacción, PHP | `normal` |
| Escena 3D, *shaders*, arquitectura, rendimiento, revisión final | `experto` |
| Comprobación visual con capturas (escritorio y móvil) | `normal` |

El modelo caro, solo para lo difícil. Si un trabajo no encaja, se pregunta a Diego.

---

## 7. Lo que se evalúa: cómo usamos la IA

- **`docs/registro-ia.md`:** una entrada por sesión, con:
  - la fecha y el agente o modelo;
  - el encargo resumido;
  - qué generó la IA;
  - qué revisó, cambió o descartó la persona.
- **`docs/proceso/`:** capturas antes y después, y los prompts que mejor han funcionado.
- **«Cómo se hizo»:** un vídeo o unas diapositivas para la defensa con el proceso completo: idea → prompt → agentes → revisión → resultado.
- Cada miembro sabe explicar qué pidió, qué hizo la IA y qué decidió él.

---

## 8. Hoja de ruta

| Fase | Qué | Listo cuando… |
|---|---|---|
| **0** | Base técnica | Hecho |
| **1 · Cimientos** | Rama `rediseno-3d`, `web/vendor/` con las librerías, `importmap`, cursor con la estrella y Lenis | El cursor y el scroll suave funcionan en las 6 páginas sin internet |
| **2 · Portada 3D** | Estrella 3D sobre el mar con *shader*, interacción y alternativa estática | 60 fps en el portátil del centro y portada por debajo de 3 MB |
| **3 · Movimiento** | ScrollTrigger, transiciones entre páginas y tarjetas de centros con inclinación y filtros | Las 6 páginas con el nuevo movimiento, AA y bien en el móvil |
| **4 · Asistente y centros** | Asistente integrado en el nuevo diseño; globo o mapa 3D (P2) | Asistente con los 3 avatares y aviso de IA |
| **5 · Datos** | Panel, reservas y votos (solo si hay MySQL) | CRUD completo con datos de ejemplo marcados |
| **6 · Pulido** | Rendimiento, accesibilidad, modo sin internet y prueba en el servidor real | Funciona en http://172.26.10.1:8088/web/ desde un PC del centro |
| **7 · Defensa** | «Cómo se hizo», registro de IA y presentación | Ensayo cronometrado |

---

## 9. Preguntas abiertas

1. **El SVG oficial de la estrella de La Salle:** pedírselo a la organización o al centro.
2. **¿Los PCs del centro y el proyector tiran de WebGL?** Probarlo en la fase 2.
3. **¿Tiene MySQL el servidor?** Decide si hay fase 5.
4. **¿Acepta Santander la paleta y salir en la web?** Se les pregunta el jueves.
5. **El `centros.txt` del servidor no coincide con el local.** Averiguar cuál es el bueno.

---

## 10. Prompt de arranque

Está en el mensaje del chat del 02/12 y se pega tal cual en Claude Code, abierto en la carpeta del repo.
