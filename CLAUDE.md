# Santander_5x8

Proyecto de clase del grupo 8 (Iván, David y Diego). Web en PHP, CSS, Bootstrap local y JavaScript para la III Feria Virtual La Salle Business Match 2027.
**Objetivo desde el 02/12/2026: demostrar el mejor uso de la IA.** La web tiene que impresionar visualmente (3D, movimiento, cursor con la estrella de La Salle) y el proceso tiene que quedar documentado.
Plan y prioridades: `docs/PLAN_CLAUDE_CODE.md` (v2). Alcance de partida: `docs/solicitud-rediseno-web.pdf` (7 puntos, se siguen cumpliendo).
Si el plan v2 y los documentos anteriores (`docs/entregas/`, `docs/guia-feria.html`) no coinciden, manda el plan v2.

- `web/config.php`: textos, fecha, menú, programa, foros, reels y contacto.
- `web/centros.txt`: un centro por línea `nombre|ciudad|descripción|siglas|URL|imagen`.
- `web/header.php` / `footer.php`: partes comunes; `funciones.php`: lectura de centros.
- `web/hola.css`: diseño (paleta Cantábrico). `web/asistente.js`: asistente pixel art con respuestas grabadas.
- `base_datos.sql`: esquema MySQL (se importa una vez en el servidor). La web usa **una sola conexión: `db()` de `web/lib/db.php`**, que lee `DB_DSN`, `DB_USUARIO` y `DB_CLAVE` de `web/config.local.php` (plantilla: `config.local.example.php`). Sin ese archivo, en local usa SQLite.
- Librerías (three.js, GSAP, Lenis…) en `web/vendor/` con la versión fijada: **nada de CDN**, la red del centro puede no tener internet.
- Rutas de recursos siempre relativas: en el servidor el contenido de `web/` es la raíz del sitio (`/var/www/Grupo8`), en el repo vive en `/web/`.
- Servidor: web en http://172.26.10.1:8088/ (carpeta `/var/www/Grupo8`, con MySQL), FTP con FileZilla al host 172.26.10.1 (solo desde la red del centro). Se sube el CONTENIDO de `web/`, no la carpeta `web`, **excluyendo `web/videos/`** (pesa y ya está arriba; solo se vuelve a subir si cambia un vídeo), `config.local.php` y `diagnostico.php`.
- Base de datos del servidor: MySQL. Se crea importando `docs/base_datos_servidor.sql` en phpMyAdmin (no se crea sola). Si la BD falla, la web sigue con los datos de archivos y desactiva registro, acceso y votación con un aviso; el motivo queda en el `error_log` del servidor. Para investigarlo, `web/diagnostico.php` (temporal, está en `.gitignore`: súbelo, mira y bórralo del servidor).
  Las credenciales las pone Diego en el Gestor de sitios de FileZilla: nunca en archivos, git ni chat.
- Solo contenido confirmado por la organización. El formulario de inscripción no está en la solicitud.
- Repo público: sin claves, caras, vídeos ni datos personales (`.gitignore` ya excluye `*.mp4`, `material/videos`, `material/audios` e `inscripciones.*`).
- Se trabaja en la rama `rediseno-3d`. Nada de commits ni push sin que Diego lo revise.
- Claude Code construye con los subagentes de Aria (`rapido`, `normal`, `experto`; el caro, solo para lo difícil). Diego dirige, decide el diseño y aprueba cada cambio.
- Antes de cada bloque de trabajo, explica en pocas líneas qué vas a hacer y por qué. Al terminar, apunta la sesión en `docs/registro-ia.md`.
- Lo visual se comprueba con capturas (escritorio y móvil) antes y después de cambiarlo.
- Estado actual del rediseño, qué se ha hecho y qué falta: `docs/ESTADO_DISENADOR_03-12.md` (léelo primero al retomar).
