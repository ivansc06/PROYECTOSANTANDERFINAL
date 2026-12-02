# Business Match 2027 · Investigación y traspaso para Codex

Grupo 8 (Iván, David y Diego) · 2.º DAM · La Salle Santo Ángel (Zaragoza).
Versión 1 (02/12/2026, 11:50). Se irá ampliando: mira la fecha y la versión.
Repo: `D:\Proyectos_Importantes\PROYECTOSANTANDERFINAL`. Antes de nada, lee `CLAUDE.md` y `docs/PLAN_CLAUDE_CODE.md` (v2).

---

## 0. Cómo usar este documento (para Codex)

1. Léelo entero y después lee `CLAUDE.md`, `docs/PLAN_CLAUDE_CODE.md`, `base_datos.sql` y la carpeta `web/`.
2. Trabaja en la rama `rediseno-3d`. **No hagas commit ni push**: enséñale el diff a Diego.
3. Antes de cada bloque, explica en 3–5 líneas qué vas a hacer y por qué.
4. **No inventes datos de la feria** (centros, programa, empresas): salen de los documentos de la organización. Si faltan, deja huecos marcados como `PENDIENTE`.
5. Sin CDN, sin claves en el repo, sin caras ni vídeos en git.

---

## 1. Requisitos

### 1.1 Del profesor (obligatorios, 02/12/2026)

| Id | Requisito |
|---|---|
| **R1** | **Zona privada de empresas o centros** (con login): cada uno gestiona su nombre, enlaces de Google Meet, vídeos, logo, stand, teléfono, dirección y datos de contacto |
| **R2** | **Zona de visitantes:** registro, inicio de sesión y **zona de votación** |
| **R3** | **Enlaces a los programas** |
| **R4** | **20 centros participantes** |

### 1.2 De la solicitud de Santander (`docs/solicitud-rediseno-web.pdf`)

Dicen que les gusta la estructura general de la web del año anterior, y que «el texto, idioma y colores son a vuestra elección siguiendo el tema».

| Id | Qué piden |
|---|---|
| **S1** | Colores institucionales azul y amarillo, gris para suavizar el amarillo y blanco como principal |
| **S2** | Título «III FERIA VIRTUAL LA SALLE BUSINESS MATCH 2027» y tipografía moderna y legible |
| **S3** | Botones con esquinas redondeadas, azul con texto amarillo o blanco, y efecto al pasar el ratón |
| **S4** | Más espacio entre secciones (centros participantes) |
| **S5** | Programa en horizontal y sección con los foros de otros años |
| **S6** | Cuenta atrás (días, horas, minutos y segundos) al estilo de las ofertas de una tienda online |
| **S7** | Reels (vídeos cortos) y enlaces directos a cada centro |

### 1.3 Lo que falta para cumplirlos

- **La solicitud no trae la lista de los 20 centros, ni el programa, ni los datos de las empresas.** Diego tiene que pedir el documento con esos datos. Mientras tanto: datos de ejemplo marcados como `EJEMPLO`.
- **Pedir el enlace de la web del año anterior.** Santander dice que le gusta su estructura.
- **¿Tiene MySQL el servidor del centro (172.26.10.1)?** R1 y R2 lo necesitan. Si no lo tiene, el plan B es SQLite con PDO (un archivo `.sqlite` fuera de la carpeta pública).

---

## 2. Lo que hemos encontrado (con fuentes)

| Referencia | Qué es | Qué nos sirve |
|---|---|---|
| La Salle Talent Week (Barcelona) — https://talentweek.salleurl.edu/en/es/virtualmeetings-0 | Reuniones 1:1 virtuales entre empresas y alumnos de la red La Salle | Las empresas publican ofertas para hacer «Match» con los perfiles que les interesan: es nuestro «Haz tu match» |
| Feria Virtual de Empleo UNIR — https://www.unir.net/estudia-con-nosotros/bolsa-de-empleo-coie/feria-virtual-empleo/inscripcion-empresas/ | Feria online con stand gratuito por empresa | Cada empresa tiene su espacio online, actualiza su stand en tiempo real y no necesita atenderlo todo el rato (R1) |
| Interempresas · stands virtuales — https://www.interempresas.net/information/virtualFair.asp | Stands virtuales por niveles | El stand básico trae datos de contacto, geolocalización, web, productos, 1 catálogo PDF y 1 vídeo: casi los campos de R1 |
| IFEMA Fruit Attraction · Premios Mejor Stand — https://www.ifema.es/fruit-attraction/horario-actividades/premios-mejor-stand | Premios por categorías | Un jurado elige unas categorías y el premio «Aclamado por el público» lo votan los visitantes: modelo para R2 |
| Feria virtual escolar (Costa Rica) — https://www.larepublica.net/noticia/colegiales-presentaron-ideas-sobre-negocios-rentables-en-feria-virtual | Feria de negocios de estudiantes | Categorías de premio y «empresa favorita del público» con plazo de votación (R2) |
| VIII Feria Aragonesa de Empresas Simuladas (CIFPA) — https://cifpa.aragon.es/en/viii-feria-aragonesa-de-empresas-simuladas/ | Feria de empresas simuladas de FP en Aragón, en línea en 2022 | El referente más cercano a nuestro nivel (FP, Aragón) |
| b2match — https://www.b2match.com/solutions/event-management-software | Plataforma profesional de matchmaking | Portada personalizable (colores, idiomas, móvil), agenda personal sin dobles reservas y un «marketplace» que genera la mayoría de las peticiones 1:1 |
| Universidad del Rosario · Virtual Business Match — https://urosario.edu.co/en/node/8420 | Rueda de negocios virtual universitaria | Formulario de intereses y asistente virtual con mascota (idea de nuestro avatar) |

**No encontrado:** las webs de la I y la II Feria Virtual La Salle Business Match no están publicadas en internet. No hay «webs ganadoras» públicas con las que comparar: hay que pedirlas a la organización o al profesor.

---

## 3. Propuesta de estructura (recomendación)

### 3.1 Zonas y páginas

| Zona | Páginas | Quién entra |
|---|---|---|
| Pública | `index.php` (portada 3D y cuenta atrás), `centros.php` (los 20 con buscador), `centro.php?id=` (stand), `programa.php` (horizontal, con enlaces), `foros.php` (otros años), `reels.php`, `votar.php` (resultados cuando se cierre) | Todos |
| Visitantes | `registro.php`, `login.php`, `votar.php` (votar), `mi-cuenta.php` | Visitante registrado |
| Empresas | `empresa/login.php`, `empresa/panel.php` (editar el stand), `empresa/videos.php` | Empresa o centro (una cuenta por centro, la crea el admin) |
| Administración | `admin/` (alta de los 20 centros, abrir y cerrar la votación, moderar vídeos) | Grupo 8 |

### 3.2 Modelo de datos (borrador para MySQL)

```sql
-- usuarios: un único login con rol
CREATE TABLE usuarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL UNIQUE,
  hash_clave VARCHAR(255) NOT NULL,           -- password_hash()
  rol ENUM('visitante','empresa','admin') NOT NULL,
  verificado TINYINT(1) NOT NULL DEFAULT 0,
  creado TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
-- los 20 centros/empresas y su stand
CREATE TABLE centros (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT UNIQUE,                       -- cuenta de la empresa (puede ser NULL al principio)
  nombre VARCHAR(150) NOT NULL,
  ciudad VARCHAR(100), descripcion TEXT,
  logo VARCHAR(255),                           -- ruta en web/subidas/logos/
  stand_color VARCHAR(7), stand_modelo VARCHAR(50),
  enlace_meet VARCHAR(255),                    -- validar: https://meet.google.com/xxx-yyyy-zzz
  telefono VARCHAR(20), direccion VARCHAR(255), email_contacto VARCHAR(190), web VARCHAR(255),
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
);
CREATE TABLE videos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  centro_id INT NOT NULL, titulo VARCHAR(150), ruta VARCHAR(255) NOT NULL, aprobado TINYINT(1) DEFAULT 0,
  FOREIGN KEY (centro_id) REFERENCES centros(id)
);
CREATE TABLE votos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NOT NULL, centro_id INT NOT NULL, categoria VARCHAR(50) NOT NULL DEFAULT 'publico',
  creado TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE (usuario_id, categoria),              -- un voto por visitante y categoría
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id), FOREIGN KEY (centro_id) REFERENCES centros(id)
);
CREATE TABLE programa (
  id INT AUTO_INCREMENT PRIMARY KEY,
  dia DATE, hora TIME, titulo VARCHAR(150), centro_id INT NULL, enlace VARCHAR(255)
);
CREATE TABLE ajustes (clave VARCHAR(50) PRIMARY KEY, valor VARCHAR(255)); -- votacion_abierta, fecha_inicio...
```

### 3.3 Seguridad mínima (PHP)

- `password_hash()` y `password_verify()`; `session_regenerate_id(true)` al iniciar sesión; cookies `HttpOnly` y `SameSite=Lax`.
- PDO con consultas preparadas siempre. Token CSRF en todos los formularios.
- Comprobar el rol en cada página privada (`requiere_rol('empresa')`). Una empresa solo puede editar **su** centro (`WHERE usuario_id = ?`).
- **Subidas:**
  - Logo: PNG, JPG, WEBP o SVG saneado, de 1 MB como máximo.
  - Vídeo: MP4 de 50 MB como máximo.
  - Comprobar el tipo con `finfo`, renombrar con un id aleatorio y guardar en `web/subidas/`, sin ejecutar PHP ahí (`.htaccess`).
- **Votación:** solo con cuenta verificada, abierta o cerrada con `ajustes.votacion_abierta`, y `UNIQUE` en la base de datos para no votar dos veces.
- Claves de la BBDD en `web/config.local.php` (en `.gitignore`), con una plantilla `config.local.example.php`.

### 3.4 Datos personales (RGPD y LOPDGDD) — revisar en la versión 2

- Visitantes: pedir lo mínimo (correo y contraseña; nombre opcional). Política de privacidad y casilla de consentimiento.
- En España, el consentimiento digital propio se puede dar desde los 14 años; si votan alumnos más jóvenes, hace falta permiso de sus padres.
- Empresas: teléfono y dirección son datos de contacto del centro, que se publican porque la empresa los pone. No publicar los correos de los visitantes.
- No subir a git ninguna base de datos con datos reales.

---

## 4. Lo visual (resumen del plan v2)

Portada 3D (estrella de La Salle sobre el mar Cantábrico), cursor con la estrella, scroll animado (GSAP ScrollTrigger y Lenis) y transiciones entre páginas.
**Nuevo:** el stand de cada centro (R1) puede ser una tarjeta 3D con su color y su logo, y la votación (R2), un ranking animado cuando se cierre.
Todo en `web/vendor/`, sin CDN. GSAP es gratis, plugins incluidos (licencia estándar de Webflow); three.js y Lenis son MIT.

---

## 5. Tareas para Codex (por orden)

1. **Auditoría:** qué existe en `web/`, qué cumple de R1–R4 y S1–S7. Tabla en `docs/proceso/auditoria.md`.
2. **Base de datos:** ampliar `base_datos.sql` con el modelo del punto 3.2 y datos `EJEMPLO` de 20 centros marcados. Añadir `web/lib/db.php` (PDO) y `web/lib/auth.php` (sesiones, roles, CSRF).
3. **R2:** registro, login y votación de visitantes, con una prueba de voto duplicado.
4. **R1:** login de empresa y panel para editar el stand (campos de R1), con subida de logo y vídeo.
5. **R3 y R4:** programa horizontal con enlaces y página de centros con los 20 y buscador.
6. **Admin:** alta de centros y cuentas, abrir y cerrar la votación.
7. **Visual (plan v2):** cursor, portada 3D, animaciones, sobre las páginas ya funcionales.
8. **Registro:** cada bloque en `docs/registro-ia.md` (fecha, herramienta, encargo, qué hizo la IA y qué decidió Diego).

**Criterios de «hecho»:**
- Funciona en local (`C:\xampp\php\php.exe -S 127.0.0.1:8088 -t web`) y sin internet.
- Sin errores en la consola.
- Contraste AA.
- Una empresa no puede editar otra.
- Un visitante no puede votar dos veces.
