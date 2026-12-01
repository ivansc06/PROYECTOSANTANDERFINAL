# Santander_5x8 · III Feria Virtual La Salle Business Match 2027 (grupo 8)

Repositorio del grupo: Iván, David y Diego. Web en PHP con Bootstrap y `hola.css`.
Lo que se publica en el servidor del centro está **solo** en `web/`.

```
PROYECTOSANTANDERFINAL/
├── web/                     ← ESTO es lo que se sube por FileZilla a /web/
│   ├── config.php           textos, fecha, menú, programa, foros, reels y contacto
│   ├── header.php, footer.php, funciones.php
│   ├── index.php, centros.php, programa.php, foros.php, reels.php, inscripcion.php
│   ├── centros.txt          un centro por línea: nombre|ciudad|descripción|siglas|URL|imagen
│   ├── hola.css             diseño de la feria
│   └── bootstrap-5.3.8-dist/  Bootstrap en local (CSS y JS)
├── base_datos.sql           base de datos (David); la web aún no la usa
├── docs/
│   ├── solicitud-rediseno-web.pdf   encargo de Santander (7 puntos)
│   ├── guia-feria.html              estado, checklist y cómo subir
│   └── entregas/                    documentación y presentaciones entregadas
├── material/                ← NO se sube: referencia
│   ├── web-anterior/        PHP recibido al principio y prueba1.php
│   ├── img-ejemplo/         SVG de ejemplo (centros, foros, reels)
│   └── LaSalleBusiness2027.sql
├── abrir-en-local.bat       levanta la web en http://127.0.0.1:8080 con XAMPP
└── CLAUDE.md
```

1. Para probar en local: doble clic en `abrir-en-local.bat` (XAMPP en `C:\xampp`).
2. Por FileZilla solo se sube el contenido de `web/`. Nunca `material/`, `docs/` ni ficheros de inscripciones.
3. Las contraseñas del servidor van en el Gestor de sitios de FileZilla, nunca en archivos ni en git.
