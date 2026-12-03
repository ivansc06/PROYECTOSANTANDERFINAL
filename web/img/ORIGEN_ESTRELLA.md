# Origen de la estrella de La Salle

- **Fuente:** web oficial de La Salle Santo Ángel, https://lasallesantoangel.es/ (PNG de la estrella dorada en contorno).
  Falta apuntar aquí la URL exacta del archivo si se quiere citar.
- **Descargada:** 02/12/2026 como `estrella-lasalle.png` (512 × 512, PNG con transparencia).
- **`estrella-lasalle.svg`:** vectorizada del PNG oficial el 02/12/2026, **no redibujada**.
  Se trazó el borde del canal alfa (marching squares al 50 %), se simplificó (Ramer-Douglas-Peucker, 0,45 px)
  y se suavizó con curvas Bézier. Contorno exterior e interior en un solo `path` con `fill-rule="evenodd"`.
  Color de relleno: `#e9b21e`, el dorado medido en el PNG.
- **Comprobación:** renderizado a 512 × 512 y comparado con el PNG: coincidencia (IoU) del 96 %;
  las diferencias son de medio píxel en el borde por el antialias.
- Se usa en el cursor (`js/cursor.js`) y en la portada 3D (`js/escena-portada.js`).
- Si la organización nos pasa su SVG oficial, se sustituye este archivo por ese.
