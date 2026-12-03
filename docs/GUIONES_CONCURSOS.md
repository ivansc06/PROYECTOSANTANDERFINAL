# Guiones de los vídeos de concursos · III Feria Virtual La Salle Business Match 2027

Cuatro piezas **verticales (9:16), de 8 s cada una** (el PDF permite hasta 30 s), una por categoría del concurso. Se ven dentro de la web (`web/concursos.php`) con la etiqueta visible **«Vídeo generado con IA»**.
Los archivos van en `web/videos/concursos/` (`pitch`, `detras`, `spot`, `socio`; `.mp4` o `.webm`). `.gitignore` excluye los `*.mp4`: se suben por FTP.
Estilo común: paleta Cantábrico (azul #1f5faf, turquesa #12b5a5, amarillo #ffd100, toques coral #ff6b4a), estética de juguete isométrico y pasteles saturados, como el mercadillo de la web. **Sin personas reales, sin logos ajenos, sin marcas.** El único símbolo es la estrella de cinco puntas hecha de constelación (el logo del proyecto).
Voz en off en español de España, tono cercano, 1 frase de unos 15 palabras (≈6 s). Subtítulos grabados en el propio vídeo para verlo sin sonido.

Base real de las ideas (ver `docs/INVESTIGACION_EMPRESAS.md` y `web/concursos.php`): concursos de La Salle Santo Ángel (Zaragoza) y La Salle Santander.

---

## 1 · Pitch Comercial · `#PitchLSBM2026` (premio a la viralidad)

- **Voz:** «Una frase. Diez segundos. Tu idea tiene que convencer antes de que acabe el ascensor.»
- **Prompt de vídeo:** Vertical 9:16, 8 seconds. Isometric toy-style cutaway of a small glass elevator going up a colorful building; inside, a paper-craft character holds a glowing yellow speech bubble. Pastel blue, turquoise and yellow, soft shadows, smooth upward camera. On-screen subtitle in Spanish at the bottom. No real people, no logos, no brands.
- **Subtítulo:** «Una frase para convencer».

## 2 · Detrás de las Cámaras · `#BehindLSBM2026` (jurado)

- **Voz:** «Antes del cartel, hay un boceto. Antes del éxito, hay mucho trabajo que no se ve.»
- **Prompt de vídeo:** Vertical 9:16, 8 seconds. Isometric toy-style design studio in cutaway: a sketch on a desk becomes a finished poster, pencils and paint pots moving by themselves, a small spotlight turns on. Pastel palette with blue and yellow accents, soft light, slow camera orbit. Spanish subtitle at the bottom. No real people, no logos.
- **Subtítulo:** «Del boceto al cartel».

## 3 · Spot Comercial · `#SpotLSBM2026` (jurado)

- **Voz:** «Tres pulsos para contar una historia: empieza, cambia y termina con ganas de más.»
- **Prompt de vídeo:** Vertical 9:16, 8 seconds. Isometric toy-style miniature film set: a clapperboard closes, a tiny story plays in three beats on three connected stages (start, change, end), warm yellow light, turquoise sea in the background. Smooth sideways camera. Spanish subtitle at the bottom. No real people, no logos.
- **Subtítulo:** «Tres pulsos, una historia».

## 4 · Recomienda a tu Socio · `#SocioLSBM2026` (jurado)

- **Voz:** «Zaragoza y Santander, dos ciudades, un mismo reto: encontrar al socio que complete tu idea.»
- **Prompt de vídeo:** Vertical 9:16, 8 seconds. Isometric toy-style map with two small cities, one inland and one by the sea, two golden constellation stars drawing a line toward each other and joining into one bigger star. Pastel blue, turquoise and yellow, soft shadows, slow top-down camera. Spanish subtitle at the bottom. No real people, no logos.
- **Subtítulo:** «Dos ciudades, un socio».

---

## Cómo producirlos

1. **ElevenLabs** (conector de claude.ai): necesita **plan de pago**. El plan gratuito de Diego no permite vídeo y tiene 50 créditos de voz. Modelo: `bytedance-seedance-v2.5`; voz: una de `creative_list_voices` en español.
2. **Google AI Studio (Veo 3.1)**: pegar el prompt, formato vertical, 8 s, con audio. Necesita facturación activa.
3. Guardar cada pieza como `pitch.mp4`, `detras.mp4`, `spot.mp4` y `socio.mp4` en `web/videos/concursos/` y mantener `web/img/concursos/<clave>.jpg` como póster. `concursos.php` busca `.webm`: añadir también `.mp4` o convertir.
4. Revisar cada vídeo antes de subirlo: sin texto deformado, sin logos, sin caras reconocibles.
