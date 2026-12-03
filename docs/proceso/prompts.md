# Prompts que funcionaron

## 02/12/2026 · Adaptar la web a la solicitud de la organización
- «Lee CLAUDE.md y el plan. Aplica estos 5 puntos de la solicitud de la organización. Usa enlaces "#" con la etiqueta "Enlace por confirmar" si no hay URL real; no inventes direcciones.» Evita datos inventados.
- «Etiqueta como "Ejemplo" lo que no sea real y añade "Vídeo generado con IA" donde proceda.» Cumple lo de «solo contenido confirmado» y el aviso de IA.
- «Deja data-attributes (data-nombre, data-centro, data-sector) en cada tarjeta.» Prepara la web para que otro agente anime los filtros sin tocar mi código.
- «Comprueba con capturas de escritorio y móvil, consola sin errores y que el .ics se descarga.» Obliga a verificar antes de dar por hecho.

## 02/12/2026 · Capa «Cantábrico 3D» y portada 3D
- «La estrella oficial está en img/estrella-lasalle.png. NO la redibujes: vectorízala trazando su contorno y compara visualmente el SVG con el PNG.» Evita que la IA invente el logotipo; la comparación (96 % de coincidencia) lo demuestra.
- «Usa clases o atributos data-anim que el otro agente pueda poner en sus páginas y documenta el contrato en web/js/LEEME.md.» Permite que dos agentes trabajen a la vez sin pisarse.
- «Comprueba que funciona con la red desconectada interceptando las peticiones con Playwright, el contraste AA del texto sobre la escena, y emula prefers-reduced-motion y la versión sin WebGL.» Convierte «queda bonito» en pruebas medibles (0 peticiones externas, contraste mínimo 5,7:1).
