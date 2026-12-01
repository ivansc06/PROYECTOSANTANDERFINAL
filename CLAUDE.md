# Santander_5x8

Proyecto de clase del grupo 8 (Iván, David y Diego). Web en PHP, CSS, Bootstrap local y JavaScript.
Alcance de partida: `docs/solicitud-rediseno-web.pdf` (7 puntos). Estado y flujo de trabajo: `docs/guia-feria.html`.
Plan de mejora a partir de diciembre: `docs/PLAN_CLAUDE_CODE.md`.
Si `docs/PLAN_CLAUDE_CODE.md` y `docs/entregas/Rediseno_web_BusinessMatch2027_G8.pdf` no coinciden, manda el documento del grupo.

- `web/config.php`: textos, fecha, menú, programa, foros, reels y contacto.
- `web/centros.txt`: un centro por línea `nombre|ciudad|descripción|siglas|URL|imagen`.
- `web/header.php` / `footer.php`: partes comunes; `funciones.php`: lectura de centros.
- `web/hola.css`: diseño. La cuenta atrás está en un `<script>` al final de `index.php`.
- `base_datos.sql`: base de datos de David. La web todavía lee archivos; conectarla es decisión del grupo.
- Rutas de recursos siempre relativas (la web vive en `/web/`). Bootstrap CSS y JS en local: la red del centro puede no tener internet.
- Servidor: web en http://172.26.10.1:8088/web/, FTP con FileZilla al host 172.26.10.1 (solo desde la red del centro).
  Las credenciales las pone Diego en el Gestor de sitios de FileZilla: nunca en archivos, git ni chat.
- Solo contenido confirmado por la organización. El formulario de inscripción no está en la solicitud.
  No publicar ficheros con registros personales (`inscripciones.php` está en `.gitignore`).
- Este repositorio es compartido: nada de commits ni push sin que Diego lo revise.
- Diego hace el trabajo; Claude guía, explica y revisa.
