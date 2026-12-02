# Auditoría · 2 de diciembre de 2026 (v2, estado actual)

Rama `rediseno-3d`. Tarea 1 de `docs/INVESTIGACION_FERIA_CODEX.md`. Se ha leído el código de `web/`, `base_datos.sql`, la solicitud de Santander (`docs/solicitud-rediseno-web.pdf`, 7 puntos) y los requisitos del profesor (R1–R4).

**Cómo se ha comprobado:** lectura del código y `php -l` sobre todos los `.php` de `web/` (XAMPP, PHP con `pdo_mysql`, `pdo_sqlite` y `fileinfo`): **sin errores de sintaxis**. **No se ha ejecutado la web** ni probado en navegador en esta pasada; lo marcado «sin probar» necesita una prueba manual o un test.

Estados: **Hecho** (existe y encaja), **Parcial** (existe, falta algo concreto), **Pendiente** (no existe o depende de datos).

## Requisitos del profesor

| Id | Estado | Evidencia | Qué falta |
|---|---|---|---|
| **R1** Zona privada de empresas o centros | Hecho (sin probar) | `empresa/login.php`, `empresa/panel.php` (nombre, Meet, logo, stand, teléfono, dirección, contacto), `empresa/videos.php`. Edición limitada a su centro (`centro_actualizar($centro_id, $usuario_id…)`). Meet validado con `meet.google.com/xxx-yyyy-zzz` | Vista previa del stand para la empresa. Probado por script que una empresa no edita otro centro. No hay carpeta `web/subidas/` creada (se crea al subir; comprobar permisos) |
| **R2** Visitantes: registro, login y votación | Hecho (probado por script) | `registro.php` (casilla «14 años o más» y privacidad), `login.php`, `mi-cuenta.php`, `votar.php`, `votos` con `UNIQUE (usuario_id, categoria)`, categorías en BBDD, abrir/cerrar con `ajustes`, limitador de intentos, CSRF | Prueba automática hecha (`herramientas/pruebas.php`, 34 comprobaciones OK). La verificación del correo no envía nada: decidir si se deja así |
| **R3** Enlaces a los programas | Parcial | `programa.php` horizontal con enlace de actividad, Meet por bloque, `programa-ics.php`, Google Calendar y Outlook; «Ver programa oficial» sale solo si hay `$enlaceProgramaOficial` | Falta el enlace oficial y los horarios reales (PENDIENTE de la organización) |
| **R4** 20 centros participantes | Parcial | `base_datos.sql` siembra 20 «Centro EJEMPLO nn» (marcados `ejemplo = 1`); `centros.php` lista desde BBDD con buscador y filtro en vivo | La lista real de los 20 no está en la solicitud. `centros.txt` solo tiene 5 y es el modo antiguo (sin BBDD). Si no hay MySQL se usa SQLite (`db.php`) |

## Solicitud de Santander (S1–S7)

| Id | Estado | Evidencia | Qué falta |
|---|---|---|---|
| S1 Colores azul, amarillo, gris y blanco | Hecho | Paleta en `hola.css`; la portada añade turquesa y coral (Cantábrico) | Decidir si Santander acepta esos extras (pregunta abierta nº 4 del plan) |
| S2 Título y tipografía | Hecho | Título en `config.php`; Outfit e Inter en `web/fuentes/` | — |
| S3 Botones | Hecho | `btn-feria` redondeado, azul con texto amarillo o blanco y estado hover | Revisar contraste en todos los estados |
| S4 Más espacio entre secciones | Hecho | Rejilla y `.seccion` con separación | Comprobar con capturas en móvil |
| S5 Programa horizontal y foros | Parcial | `programa.php` (scroll horizontal), `foros.php` | Foros no está en el menú; horarios e histórico pendientes |
| S6 Cuenta atrás | Hecho | Contador en portada (días, horas, minutos, segundos) | Fecha: 03/02/2027 (solicitud de desarrollo) frente a 18/03 y 15/03 (antiguos): **decide Diego**. Falta la hora |
| S7 Reels y enlaces a centros | Parcial | `reels.php` redirige a `concursos.php`; 4 MP4 y 4 pósteres de reel; fichas `centro.php?id=` | Los MP4 están fuera de git (`*.mp4` ignorados): no llegarán al repo ni a otro PC. Los reels son material del grupo, no de los centros |

## Lo que pidió Diego además: modelo 3D, vídeos y emblemas

| Parte | Estado | Evidencia | Qué falta |
|---|---|---|---|
| Modelo 3D | Hecho (probado en Edge) | Pabellón 3D con los 20 stands (color, emblema, rótulo), 3 formas según `stand_modelo` (`clasico`, `arco`, `mirador`), hover, clic a la ficha, teclado, filtro en vivo, alternativa sin WebGL y móvil. Capturas `docs/proceso/despues/pabellon_*.png` | Sin modelos GLB (geometría de three.js, con instancing). 60 fps medidos solo en este PC. Falta probar un logo subido de verdad como textura |
| Vídeos | Hecho para el ejemplo | `empresa/videos.php` (enlace o MP4), moderación, y un vídeo de muestra aprobado por centro EJEMPLO con póster SVG propio y reel local (`videos/reel-*.mp4`, fuera de git) | MP4 subido y reproductor sin probar. Los enlaces de YouTube necesitan internet. Migración en MySQL sin ejecutar |
| Centros con emblemas | Hecho | 20 emblemas SVG ficticios (`web/img/emblemas/`, generados con `herramientas/generar_emblemas.php`, saneados), usados solo si el centro no tiene logo subido | — (no son veraces, como pidió Diego) |

## Seguridad y datos personales (del punto 3.3 y 3.4 de la investigación)

| Control | Estado |
|---|---|
| `password_hash`/`password_verify`, rehash al entrar | Hecho |
| `use_strict_mode`, cookie HttpOnly y SameSite=Lax, `session_regenerate_id(true)` al hacer login | Hecho |
| CSRF en formularios, `requiere_rol`, PDO con consultas preparadas | Hecho |
| Subidas: lista cerrada, `finfo`, nombre aleatorio, `subida.php` como intermediario | Hecho (sin probar). Falta confirmar el `.htaccess` que impide ejecutar PHP en `subidas/` y que la carpeta quede fuera de la pública |
| Menores: casilla de 14 años y consentimiento | Hecho. Comprobar si sube a 16 años antes de publicar |
| Claves en `config.local.php` (en `.gitignore`) | Hecho (`config.local.example.php`) |

## Pendiente de la investigación y fuera de la web

- La lista real de los 20 centros, el programa, la fecha y los datos de las empresas: los tiene que dar la organización. Mientras tanto, todo marcado `EJEMPLO` o `PENDIENTE`.
- Averiguar si el servidor (172.26.10.1) tiene MySQL; si no, SQLite.
- Pedir la web del año anterior.
- Resolver el desfase entre el servidor y el local (`centros.txt`, `asistente.js`, `config.php`, audios y avatares).

## Hallazgo grave encontrado y corregido durante la auditoría

`web/lib/nucleo.php` estaba truncado: faltaban `carpeta_privada()` y `comprobar_archivo_privado()`, que usan `db.php` y `subidas.php`, así que `db()` fallaba y la web no arrancaba. Se han escrito (carpetas `datos/` y `subidas/` junto a `web/`, con `.htaccess` de bloqueo y en `.gitignore`). Pendiente: comprobar en el servidor que `datos/` y `subidas/` no se sirven por HTTP.

## Hecho tras la primera auditoría

1. Pruebas de R2 y de permisos (`herramientas/pruebas.php`).
2. Emblemas de ejemplo.
3. Pabellón 3D con los 20 centros.
4. Vídeos de ejemplo.

## Qué queda

- Datos reales de la organización (centros, programa, fecha).
- Decidir fecha, Foros en el menú y Administrativos.
- Prueba en el servidor real y migración en MySQL si lo hay.

---

## Histórico: estado inicial (antes de la intervención de hoy)

R1 y R2 parciales (sesiones y consultas sin pantallas); R3 con ICS pero sin enlace oficial; R4 con 5 centros en `centros.txt`; S1–S4 y S6 hechos; S5 y S7 parciales. La portada three.js, el cursor, GSAP, Lenis y la alternativa estática ya existían en la copia.
