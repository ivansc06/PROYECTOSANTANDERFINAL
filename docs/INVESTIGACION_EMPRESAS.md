# Investigación para el apartado «Empresas» (03/12/2026)

Objetivo: apoyar las empresas simuladas de la web en cosas reales de los centros La Salle. Solo se ha leído; no se ha descargado ni ejecutado nada.

**Criterio de «verificado»:** la página se abrió y su contenido coincide con lo que se cita. Las que solo salen en el buscador (el servidor las bloquea al abrirlas desde aquí) se marcan aparte y NO se han puesto como enlace en `empresas.txt`.

## 1. Ediciones de La Salle Business Match

| Qué | Dónde | Estado |
|---|---|---|
| **La Salle Business Match 2025**: feria virtual de empresas simuladas, más de 40 empresas de centros La Salle de toda España. Participó 2.º de Administración y Finanzas; compradores y vendedores, stands en plataforma, reuniones por videoconferencia y concurso de spots publicitarios. Entrada del 31/01/2025 según el buscador. | https://corrales.lasalle.es/la-salle-business-match-2025-%F0%9F%92%BB%F0%9F%93%8A/ (La Salle Los Corrales de Buelna) | **No verificado por apertura**: error 526 (certificado del servidor). El título y el resumen sí salen en buscador. Probar en el navegador. |
| **I y II Feria Virtual Business Match** (ediciones previas) | – | **No encontradas.** Ninguna búsqueda devuelve páginas de esas ediciones. |
| Primera feria presencial de empresas de FP, La Salle Institución (Madrid), 30/01/2026 según el buscador | https://www.institucionlasalle.es/primera-feria-presencial-de-empresas-de-fp/ | **No verificado**: error 403. |
| Feria de Empresas Simuladas en Bilbao (BEC), 44 empresas de 29 centros, con 2.º de Administración y Finanzas de Los Corrales (dic. 2024) | https://corrales.lasalle.es/sfs/ | **No verificado**: error 526. |
| EPIWORKS, empresa simulada de La Salle Institución (Gestión Administrativa, red SEFED) | https://www.institucionlasalle.es/epiworks-nuestra-empresa-simulada-va-viento-en-popa/ | **No verificado**: error 403. |

Nada de lo anterior da nombres de empresas concretas de la feria ni webs de stands: no se han podido leer.

## 2. Páginas reales de los centros (abiertas y comprobadas)

| Centro | Título | URL | Qué dice (resumen fiel) |
|---|---|---|---|
| La Salle Manlleu | CFGS Administració i Finances | https://lasallemanlleu.cat/cicles/cfgs-administracio-finances/ | «Treballem amb una xarxa d'empreses simulades»; usa el entorno virtual empresaula; módulo 0656 Simulació empresarial (99 h). No nombra ninguna empresa. |
| La Salle Santo Ángel | Rueda de prensa «Innovación en la FP de Aragón», 25/06/2021 | https://lasallesantoangel.es/2021/06/rueda-de-prensa-la-salle-santo-angel-innovacion-en-la-fp-de-aragon/ | Reforma de las aulas de Fabricación Mecánica: el taller «pasa a simular una industria» (director Ánchel Uche); espacio «campo de entrenamiento previo al mundo laboral». |
| La Salle Santo Ángel | Proyectos de Innovación | https://lasallesantoangel.es/nuestro/proyectos-de-innovacion/ | Dos proyectos: robótica colaborativa y visión artificial en Fabricación Mecánica, y «Diseño y fabricación de componentes de drones en fabricación aditiva». |
| La Salle Santo Ángel | Ciclos de grado superior | https://lasallesantoangel.es/ofertaeducativa/fp/ciclosformativosgradosuperior/ | Automatización y Robótica Industrial, Programación de la Producción en Fabricación Mecánica y DAM. No menciona empresa simulada ni proyectos concretos de alumnos. |
| La Salle Santo Ángel | Ciclo DAM | https://lasallesantoangel.es/ofertaeducativa/fp/ciclosformativosgradosuperior/dam/ | Módulo «Proyecto intermodular de desarrollo de aplicaciones multiplataforma» (67 h). |
| La Salle Santo Ángel (directorio FP) | Ficha del centro | https://centros.lasallefp.com/centros/la-salle-santo-angel-zaragoza/8 | Lista de ciclos (electricidad, mecánica, FP básica…). No menciona empresa simulada. |
| La Salle Mollerussa | CFGS Administració i Finances | https://mollerussa.lasalle.cat/educacio/cfgs-administracio-i-finances/ | «Empresa a l'aula»: crear y dirigir tu empresa simulada, red transnacional de empresas simuladas. Sin nombres. |
| La Salle Mollerussa | CFGS Comerç Internacional | https://mollerussa.lasalle.cat/educacio/cfgs-comerc-internacional/ | Igual: empresa simulada propia en el aula. |
| La Salle Gràcia | CFGS Administración y Finanzas | https://gracia.lasalle.cat/es/ciclos/administracion-y-finanzas/ | Módulo de simulación empresarial: «creación y gestión de una empresa en un entorno virtual». Sin nombres. |
| Fundació Inform (red SEFED) | Ferias internacionales de empresas simuladas | https://inform.es/en/international-fairs-of-simulated-companies/ | Primera feria en 1996; más de 5.000 visitantes y 70 stands por edición. Contexto general, no es de La Salle. |

## 3. No encontrado

- **La Salle Santander (colegio):** en `lasallesantander.es` no hay noticias ni páginas de empresas simuladas, emprendimiento ni Business Match (revisadas la portada y `/noticias/`, última entrada 01/12/2026). Según `centros.txt` el colegio solo tiene Infantil a Bachillerato, sin FP: no es esperable que tenga empresa simulada. Las empresas de Santander de `empresas.txt` son inventadas del todo.
- **La Salle Santo Ángel:** ninguna empresa simulada ni feria de emprendimiento publicada. Lo real es la oferta técnica (robótica, mecánica, DAM) y los dos proyectos de innovación.
- **La Salle Barceloneta:** un resultado del buscador (catálogo `lasalle.cat/download/publicacions/FP_CAT.pdf`) mencionaba una empresa simulada «Velocitycar S.L.S.» y la «Escuderia La Salle Barceloneta», pero el PDF devuelve 404, así que **se descarta**.
- Buñol, Lalín, Palma, Valencia, Maravillas, Cantabria, Bilbao: nada localizado sobre Business Match o empresas simuladas.
- Junior Achievement / mini-empresas, YouTube e Instagram: no se encontró nada de estos centros; las redes no se pueden leer sin sesión.

## 4. Qué se ha hecho en `web/empresas.txt`

20 empresas, 4 por cada centro de `centros.txt`. Todas simuladas e inventadas (nombres sin marca real conocida). Cinco llevan URL en la columna 7, siempre de una página del propio centro abierta y comprobada, y se aclara en la columna 8 qué es:
- Santo Ángel: Ebro Autómata (ciclo de robótica), Pilar Apps (ciclo DAM), Moncayo 3D (proyecto de innovación de drones), Taller Cierzo (taller que simula una industria).
- Manlleu: Ter Digital (ciclo con red de empresas simuladas).

Ojo: esas URL son páginas del centro o de su proyecto de innovación, **no webs de proyectos hechos por alumnos**; no se ha encontrado ninguna web así. Barceloneta y Corrales no llevan enlace; Corrales lo lleva solo como nota (Business Match 2025).
