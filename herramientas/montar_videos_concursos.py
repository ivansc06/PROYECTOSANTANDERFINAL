"""Monta para la web los 4 vídeos en bruto de material/videos_ia/ con FFmpeg.

Uso:  python herramientas/montar_videos_concursos.py

- Vídeo: H.264, -preset veryfast, CRF 26, yuv420p, -movflags +faststart.
- Audio: AAC 128 kb/s, volumen normalizado en dos pasadas (loudnorm a -16 LUFS, pico -1,5 dB).
- Salida: web/videos/concursos/<clave>.mp4 (los .mp4 no van a git: se suben por FTP).
- Póster: web/img/concursos/<clave>.jpg, un fotograma elegido a mano de cada vídeo (segundo en FOTOGRAMA).
Necesita imageio-ffmpeg (trae su propio ffmpeg): ~/.local/veo-venv/Scripts/python.exe herramientas/montar_videos_concursos.py
"""
import json
import re
import subprocess
import sys
from pathlib import Path

import imageio_ffmpeg

RAIZ = Path(__file__).resolve().parent.parent
BRUTO = RAIZ / "material" / "videos_ia"
VIDEOS = RAIZ / "web" / "videos" / "concursos"
POSTERS = RAIZ / "web" / "img" / "concursos"
FFMPEG = imageio_ffmpeg.get_ffmpeg_exe()
MAX_MB = 3.2   # «unos 3 MB» por vídeo

# Segundo del fotograma del póster (elegido viendo cada vídeo): ascensor arriba, cartel terminado,
# castillo con fuegos artificiales y estrella grande sobre el mapa.
FOTOGRAMA = {"pitch": 6.0, "detras": 4.0, "spot": 6.0, "socio": 6.0}
# Si hay varias versiones en bruto (reintentos), se indica aquí cuál se usa: {"clave": "clave_2.mp4"}
ORIGEN = {}


def ffmpeg(*args: str) -> str:
    r = subprocess.run([FFMPEG, "-hide_banner", "-y", *args], capture_output=True, text=True, encoding="utf-8", errors="replace")
    if r.returncode != 0:
        raise SystemExit("ffmpeg falló:\n" + r.stderr[-800:])
    return r.stderr


def medir_volumen(origen: Path) -> dict:
    log = ffmpeg("-i", str(origen), "-vn", "-af", "loudnorm=I=-16:TP=-1.5:LRA=11:print_format=json", "-f", "null", "-")
    trozo = re.search(r"\{[^{}]*\"input_i\"[^{}]*\}", log, re.S)
    if trozo is None:
        raise SystemExit("No se pudo medir el volumen de " + origen.name)
    return json.loads(trozo.group(0))


def montar(clave: str) -> None:
    origen = BRUTO / ORIGEN.get(clave, f"{clave}.mp4")
    destino = VIDEOS / f"{clave}.mp4"
    m = medir_volumen(origen)
    filtro = (f"loudnorm=I=-16:TP=-1.5:LRA=11:measured_I={m['input_i']}:measured_TP={m['input_tp']}:"
              f"measured_LRA={m['input_lra']}:measured_thresh={m['input_thresh']}:offset={m['target_offset']}:linear=true,"
              "aresample=48000")
    ffmpeg("-i", str(origen), "-c:v", "libx264", "-preset", "veryfast", "-crf", "26", "-pix_fmt", "yuv420p",
           "-af", filtro, "-c:a", "aac", "-b:a", "128k", "-movflags", "+faststart", str(destino))
    ffmpeg("-ss", str(FOTOGRAMA[clave]), "-i", str(origen), "-frames:v", "1", "-vf", "scale=540:-2", "-q:v", "3",
           str(POSTERS / f"{clave}.jpg"))
    mb = destino.stat().st_size / 1e6
    aviso = "  ¡PASA DE {:.1f} MB!".format(MAX_MB) if mb > MAX_MB else ""
    print(f"{clave}: {mb:.2f} MB (volumen medido {m['input_i']} LUFS -> -16){aviso}")


if __name__ == "__main__":
    VIDEOS.mkdir(parents=True, exist_ok=True)
    POSTERS.mkdir(parents=True, exist_ok=True)
    for c in FOTOGRAMA:
        montar(c)
    sys.exit(0)
