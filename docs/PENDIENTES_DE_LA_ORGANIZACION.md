# Pendientes de la organización (solo para Diego; no se muestra en la web)

Lo que se ha dejado fuera de la web por no ser verificable. Cuando llegue el dato, se añade en el sitio indicado.

| Qué falta | Dónde se añade | Estado actual en la web |
|---|---|---|
| Enlaces de Google Meet o Teams de cada acto del programa | `web/config.php`, clave `"enlace"` de cada acto de `$programa` | Solo se ve el nombre de la sala del evento; no hay botón de entrada |
| Enlace de Meet de cada centro y de cada empresa | Columna 6 de `web/empresas.txt`; campo `enlace_meet` del centro en la base de datos | Sin botón de sala en la ficha |
| Programa oficial publicado por la organización | `$enlaceProgramaOficial` en `web/config.php` | El botón «Ver programa oficial» no se muestra |
| Horas, salas y ponentes reales | `web/config.php` | **Propuesta nuestra** (ver más abajo) |
| Contacto de los centros (teléfono, correo, dirección) | Tabla `centros` | La ficha no muestra la sección de contacto |
| Foros 2025: datos y fotos | `$foros` en `web/config.php` | 3 tarjetas sacadas del resumen de la noticia de La Salle Los Corrales; el servidor da error 526 al abrirla desde aquí. Abrirla en el navegador y confirmarla |
| Foros de 2026 y de ediciones I y II | `$foros` | No se encontró nada: omitidos |
| Imágenes de foros de Iván | `web/img/` y clave `imagen` | Están en `main`; las tarjetas usan el rótulo del tipo |
| Vídeos de concursos | `web/videos/concursos/<clave>.mp4` o `.webm` | Se ve el póster con «Vídeo generado con IA» |
| Responsable del tratamiento, contacto y plazo de conservación en privacidad | `web/privacidad.php` | Texto genérico: contacto por mensaje a @FeriaLSBM y conservación «mientras dure la feria y el plazo de reclamaciones». Cámbialo por los datos legales reales |
| Creadores administrativos de La Salle Santander | `$creadores` en `web/config.php` | Grupo omitido; añadir solo con su permiso |
| Permiso de uso de las fotos de `web/img/red-centros/` y de los escudos | — | Sin verificar (ver `docs/INVESTIGACION_CENTROS.md`) |
| Enlaces «Ver publicación del centro» de Concursos | `web/concursos.php` | No revisados en esta pasada |
| Proyectos reales de alumnos por empresa | Columna 7 de `web/empresas.txt` | Vacía: las 5 URL que había eran páginas de ciclos, no proyectos |
| Nombres y cargos de los ponentes | `descripcion` de cada acto | Solo cargos o roles genéricos |

## Programa: propuesta frente a PDF

- **De los PDF e Iván:** fecha (3 de febrero de 2027), las seis horas de inicio (10:00, 11:15, 13:00, 14:30, 16:00, 17:30), los títulos de esos seis actos, inauguración, conferencias centrales y clausura, las cuatro categorías de concurso y @FeriaLSBM.
- **Propuesta nuestra:** duración de cada acto, la división en 10 actos (presentación de los concursos, conferencia central, ronda de pitch, visita a los stands), los nombres de las salas, las descripciones y la hora de fin de la clausura (18:30).
