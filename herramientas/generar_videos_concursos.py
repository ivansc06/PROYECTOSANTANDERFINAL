"""Genera UN vídeo de concurso con Gemini Omni 1.2 Flash (Interactions API) y lo guarda en bruto.

Uso:  python herramientas/generar_videos_concursos.py pitch      (o detras, spot, socio)

- Una llamada por ejecución: no reintenta solo (cada intento cuesta unos 0,56 $).
- La clave se lee de ~/.claude/gemini_api_key.txt y nunca se imprime ni se guarda.
- Guarda en material/videos_ia/<clave>.mp4; si ya existe, usa <clave>_2.mp4, _3... (no sobrescribe).
- Apunta cada llamada en material/videos_ia/registro.json (prompt, fecha, uso de tokens, coste estimado).
"""
import base64
import json
import sys
import time
from datetime import datetime
from pathlib import Path

from google import genai
from google.genai import types

MODELO = "gemini-omni-1.2-flash"
FORMATO = {"type": "video", "aspect_ratio": "9:16", "duration": "8s", "resolution": "720p"}
PRECIO_POR_SEGUNDO = 0.07   # dólares, 720p (blog de Google, 05/11/2026)
SEGUNDOS = 8

RAIZ = Path(__file__).resolve().parent.parent
SALIDA = RAIZ / "material" / "videos_ia"

# Estilo común. Sin subtítulos (la web pone la etiqueta y el texto), sin personas, logos ni marcas.
FINAL = "No on-screen text, no letters, no people, no logos, no brands."
VOZ = 'A warm, friendly narrator speaks in Spanish from Spain, saying exactly: "{}"'
PROMPTS = {
    "pitch": (
        "Isometric toy-style cutaway of a small glass elevator going up a colorful building; inside, a paper-craft "
        "character holds a glowing yellow speech bubble. Pastel blue, turquoise and yellow, soft shadows, smooth "
        "upward camera. " + VOZ.format("Una frase. Diez segundos. Tu idea tiene que convencer antes de que acabe el ascensor.")
        + " " + FINAL
    ),
    "detras": (
        "Isometric toy-style design studio in cutaway: a sketch on a desk becomes a finished poster, pencils and paint "
        "pots moving by themselves, a small spotlight turns on. Pastel palette with blue and yellow accents, soft "
        "light, slow camera orbit. " + VOZ.format("Antes del cartel, hay un boceto. Antes del éxito, hay mucho trabajo que no se ve.")
        + " " + FINAL
    ),
    "spot": (
        "Isometric toy-style miniature film set: a clapperboard closes, a tiny story plays in three beats on three "
        "connected stages (start, change, end), warm yellow light, turquoise sea in the background. Smooth sideways "
        "camera. " + VOZ.format("Tres pulsos para contar una historia: empieza, cambia y termina con ganas de más.")
        + " " + FINAL
    ),
    "socio": (
        "Isometric toy-style map with two small cities, one inland and one by the sea, two golden constellation stars "
        "drawing a line toward each other and joining into one bigger star. Pastel blue, turquoise and yellow, soft "
        "shadows, slow top-down camera. " + VOZ.format("Zaragoza y Santander, dos ciudades, un mismo reto: encontrar al socio que complete tu idea.")
        + " " + FINAL
    ),
}


def leer_clave() -> str:
    return (Path.home() / ".claude" / "gemini_api_key.txt").read_text(encoding="utf-8").strip()


def destino_libre(clave: str) -> Path:
    SALIDA.mkdir(parents=True, exist_ok=True)
    ruta = SALIDA / f"{clave}.mp4"
    n = 2
    while ruta.exists():
        ruta = SALIDA / f"{clave}_{n}.mp4"
        n += 1
    return ruta


def uso_como_dict(interaccion) -> dict:
    uso = getattr(interaccion, "usage", None) or getattr(interaccion, "usage_metadata", None)
    if uso is None:
        return {}
    for metodo in ("model_dump", "to_dict", "dict"):
        if hasattr(uso, metodo):
            try:
                return json.loads(json.dumps(getattr(uso, metodo)(), default=str))
            except Exception:
                pass
    return {"texto": str(uso)}


def main() -> int:
    if len(sys.argv) != 2 or sys.argv[1] not in PROMPTS:
        print("Uso: generar_videos_concursos.py [" + "|".join(PROMPTS) + "]")
        return 2
    clave = sys.argv[1]
    secreto = leer_clave()
    cliente = genai.Client(api_key=secreto, http_options=types.HttpOptions(api_version="v1beta"))   # Omni solo está en v1beta
    destino = destino_libre(clave)

    print(f"Generando «{clave}» con {MODELO} ({FORMATO['duration']}, {FORMATO['aspect_ratio']}, {FORMATO['resolution']})...")
    inicio = time.time()
    try:
        interaccion = cliente.interactions.create(model=MODELO, input=PROMPTS[clave], response_format=FORMATO)
        # Si la API devolviera una operación en curso, se espera a que acabe (máximo 10 minutos).
        estados_finales = {"completed", "succeeded", "done", "COMPLETED", "SUCCEEDED", "DONE", None}
        while getattr(interaccion, "status", None) not in estados_finales and time.time() - inicio < 600:
            time.sleep(10)
            interaccion = cliente.interactions.get(interaccion.id)
        video = getattr(interaccion, "output_video", None)
        if video is None or not getattr(video, "data", None):
            print("La respuesta no trae vídeo. Estado:", getattr(interaccion, "status", "?"))
            return 1
        datos = base64.b64decode(video.data)
    except Exception as error:   # el mensaje no lleva la clave, pero se filtra por si acaso
        print("ERROR:", type(error).__name__, str(error).replace(secreto, "***")[:600])
        return 1

    destino.write_bytes(datos)
    uso = uso_como_dict(interaccion)
    registro = SALIDA / "registro.json"
    historial = json.loads(registro.read_text(encoding="utf-8")) if registro.exists() else []
    historial.append({
        "clave": clave, "archivo": destino.name, "modelo": MODELO, "formato": FORMATO,
        "fecha": datetime.now().isoformat(timespec="seconds"), "segundos_de_espera": round(time.time() - inicio),
        "bytes": len(datos), "uso": uso, "coste_estimado_usd": round(PRECIO_POR_SEGUNDO * SEGUNDOS, 2),
        "prompt": PROMPTS[clave],
    })
    registro.write_text(json.dumps(historial, ensure_ascii=False, indent=1), encoding="utf-8")
    print(f"Guardado: {destino.relative_to(RAIZ)} ({len(datos) / 1e6:.1f} MB) en {round(time.time() - inicio)} s")
    print("Uso:", json.dumps(uso, ensure_ascii=False)[:300])
    print(f"Coste estimado: {PRECIO_POR_SEGUNDO * SEGUNDOS:.2f} $")
    return 0


if __name__ == "__main__":
    sys.exit(main())
