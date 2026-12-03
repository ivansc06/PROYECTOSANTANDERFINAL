# Centros de la feria: investigación (03/12/2026)

Los 20 centros de la base de datos dejan de ser «Centro EJEMPLO NN» y pasan a ser centros de la red La Salle. **Siguen con `ejemplo = 1`**: la web los rotula «Participación por confirmar» porque la organización no ha confirmado quién participa.

Datos en `web/lib/centros_red.php` (constante `CENTROS_RED`), migración idempotente en `centros_red_migrar()` (esquema v4) y el mismo bloque de `UPDATE` en `base_datos.sql`.

## Qué se verificó y qué no

| Dato | Estado | Fuente |
|---|---|---|
| Santo Ángel (Zaragoza): Bachillerato, FP Básica, Grado Medio y Superior; calle Tomás Anzano 1 | Verificado el 03/12 en la web del centro | https://lasallesantoangel.es/ |
| Santander: Infantil, Primaria, Secundaria y Bachillerato; sin FP | Verificado el 03/12 en la web del centro | https://lasallesantander.es/ |
| Ciclos de Santo Ángel, Mollerussa y Palma | Contrastados el 03/12 con el directorio de La Salle FP (coinciden con el JSON del repo) | https://centros.lasallefp.com/ |
| Ciclos de los otros 15 centros | Copiados de `web/lib/red-centros.json` (directorio de La Salle FP, recogido en una sesión anterior). **No se han vuelto a abrir uno a uno** | Campo `fuente` de cada ficha del JSON |
| Siglas (LSSA, LSST…) | Inventadas por el equipo para el rótulo del stand; no son oficiales | — |
| `web` de los 18 no anfitriones | Es la ficha del centro en el directorio de La Salle FP, no su web propia | JSON |

Las descripciones solo citan ciclos que figuran en el directorio (hasta tres por centro, como «ejemplos»). No se ha inventado ningún grado. «Gràcia» y «La Salle Cantabria» no están: la lista es la del directorio ya usado en `red-centros.php`; Cantabria entra con Santander y Los Corrales de Buelna.

## Imágenes

`imagen` apunta a las fotos de `web/img/red-centros/` (ya usadas por el directorio) y a `centro-santo-angel.png` (logotipo, se muestra sobre blanco) y `centro-santander.jpg`. **Permiso de uso de las fotos: no verificado.** Si hay que retirarlas, la tarjeta sigue funcionando con el emblema grande sobre el color del stand.

## Emblemas

Los 20 emblemas son los de `herramientas/generar_emblemas.php`. Los centros de la misma provincia comparten color (número de plaza módulo 4) y tienen forma y símbolo distintos: Cádiz (01, 05, 09), Lleida (13, 17), Cantabria (02, 06), Barcelona (03, 07), Madrid (04, 08), Gipuzkoa (12, 16). Una provincia no es una familia perfecta: solo hay cuatro colores y algunas provincias distintas comparten el suyo.

## Plazas

01 Buen Pastor · 02 Santander · 03 Barceloneta · 04 Institución La Salle · 05 FMB Arcos · 06 San Juan Bautista (Los Corrales) · 07 Manlleu · 08 Griñón · 09 La Viña · 10 Paterna · 11 Santo Ángel · 12 Irungo · 13 Mollerussa · 14 Valladolid · 15 Girona · 16 Berrozpe · 17 Seu d'Urgell · 18 San Asensio · 19 Palma · 20 Managua.
