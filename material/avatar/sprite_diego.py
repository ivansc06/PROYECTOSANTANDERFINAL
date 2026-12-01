"""Dibuja el avatar pixel art de Diego (64x72, fondo transparente).
Uso: python sprite_diego.py   -> web/img/avatar/diego.png
Columnas: gestos. Filas: boca cerrada, a medias, abierta y parpadeo.
"""
from pathlib import Path
from PIL import Image, ImageDraw

ANCHO, ALTO = 64, 72
RAIZ = Path(__file__).resolve().parents[2]

# colores: cambia aqui lo que no te cuadre
PIEL, PIEL_S, PIEL_L = "#d69c79", "#b57a5c", "#e8b592"
PELO, PELO_L, PELO_S = "#3d261b", "#6b4630", "#241610"
BARBA = "#6a4535"
OJO, BLANCO_OJO, LABIO = "#2c1a12", "#f4ece6", "#a85a55"
NEGRO, NEGRO_L = "#17181f", "#2e303b"
BLANCO, GRIS = "#eef0f2", "#9aa0aa"
BORDE = "#0b0c10"

GESTOS = ["reposo", "pensar", "senalar", "saludar", "duda"]
FILAS = [("cerrada", False), ("media", False), ("abierta", False), ("cerrada", True)]


def dibujar(estado, boca="cerrada", parpadeo=False):
    im = Image.new("RGBA", (ANCHO, ALTO), (0, 0, 0, 0))
    d = ImageDraw.Draw(im)
    r = lambda x1, y1, x2, y2, c: d.rectangle([x1, y1, x2, y2], fill=c)
    p = lambda pts, c: d.polygon(pts, fill=c)
    px = lambda lista, c: d.point(lista, fill=c)

    # capucha y chaqueta
    p([(15, 41), (22, 36), (42, 36), (49, 41), (46, 50), (18, 50)], NEGRO)
    p([(6, 71), (8, 55), (13, 48), (22, 44), (42, 44), (51, 48), (56, 55), (58, 71)], NEGRO)
    # franjas blancas de los hombros
    d.line([(21, 45), (13, 49), (9, 56), (8, 66)], fill=BLANCO, width=2)
    d.line([(43, 45), (51, 49), (55, 56), (56, 66)], fill=BLANCO, width=2)
    d.line([(17, 55), (18, 71)], fill=NEGRO_L)
    d.line([(47, 55), (46, 71)], fill=NEGRO_L)

    # cuello
    r(26, 34, 38, 43, PIEL_S)

    # orejas
    r(18, 22, 20, 28, PIEL)
    r(44, 22, 46, 28, PIEL)
    px([(19, 24), (19, 25), (45, 24), (45, 25)], PIEL_S)
    r(44, 28, 46, 29, BORDE)  # dilatador

    # cara
    p([(21, 14), (43, 14), (43, 29), (41, 34), (36, 39), (28, 39), (23, 34), (21, 29)], PIEL)
    d.line([(22, 29), (24, 34), (28, 38)], fill=PIEL_S)
    r(29, 17, 35, 18, PIEL_L)

    # lados rapados
    r(20, 14, 22, 21, PELO)
    r(42, 14, 44, 21, PELO)
    px([(20, 20), (21, 21), (20, 18), (44, 20), (43, 21), (44, 18), (22, 19), (42, 19)], PIEL_S)

    # pelo rizado arriba
    p([(19, 16), (19, 10), (23, 6), (30, 4), (39, 4), (45, 8), (45, 16), (40, 15), (24, 15)], PELO)
    for cx, cy in [(20, 11), (23, 7), (28, 5), (33, 4), (38, 5), (43, 8), (44, 12)]:
        d.ellipse([cx - 3, cy - 3, cx + 2, cy + 2], fill=PELO)
    # flequillo de rizos
    for cx, cy in [(24, 15), (28, 16), (32, 15), (36, 16), (40, 15)]:
        d.ellipse([cx - 2, cy - 2, cx + 2, cy + 1], fill=PELO)
    for x, y in [(23, 8), (28, 5), (34, 4), (39, 7), (26, 11), (32, 9), (37, 12), (22, 12), (30, 13), (42, 11)]:
        px([(x, y), (x + 1, y), (x - 1, y + 1)], PELO_L)
    for x, y in [(25, 9), (31, 7), (36, 9), (29, 11), (40, 13), (24, 13), (34, 13), (41, 6)]:
        px([(x, y), (x, y + 1), (x + 1, y + 1)], PELO_S)

    # cejas
    cd = -1 if estado == "duda" else 0
    r(24, 20, 29, 21, PELO_S)
    r(35, 20 + cd, 40, 21 + cd, PELO_S)

    # ojos
    for x in (25, 36):
        if parpadeo:
            r(x, 24, x + 3, 24, PIEL_S)
        else:
            r(x, 23, x + 3, 24, BLANCO_OJO)
            mx = 2 if estado == "pensar" else 1
            r(x + mx, 23, x + mx + 1, 24, OJO)
            r(x, 22, x + 3, 22, PIEL_S)

    # nariz
    r(31, 25, 32, 29, PIEL_L)
    r(33, 26, 33, 29, PIEL_S)
    r(30, 30, 33, 30, PIEL_S)

    # bigote fino, boca y perilla
    px([(28, 32), (29, 32), (30, 32), (34, 32), (35, 32), (36, 32)], BARBA)
    if boca == "abierta":
        r(29, 33, 35, 36, BORDE)
        r(30, 33, 34, 33, BLANCO_OJO)
        r(30, 36, 34, 36, LABIO)
    elif boca == "media":
        r(29, 33, 35, 34, BORDE)
        r(30, 35, 34, 35, LABIO)
    elif estado == "duda":
        d.line([(29, 35), (35, 33)], fill=LABIO)
    else:
        r(29, 33, 35, 33, LABIO)
        r(30, 34, 34, 34, PIEL_S)
    r(30, 37, 34, 38, BARBA)
    px([(29, 38), (35, 38), (31, 39), (33, 39)], BARBA)

    # pañuelo estampado
    p([(23, 40), (28, 41), (36, 41), (41, 40), (43, 46), (37, 50), (32, 51), (27, 50), (21, 46)], BLANCO)
    d.line([(23, 44), (32, 47), (41, 44)], fill=GRIS)
    for x, y in [(25, 42), (29, 44), (34, 43), (38, 42), (27, 47), (32, 49), (37, 47), (40, 45), (23, 45), (31, 42)]:
        px([(x, y), (x + 1, y + 1)], BORDE)

    # cuello de la chaqueta, cremallera y cordones
    p([(18, 43), (24, 46), (30, 53), (30, 55), (21, 50)], NEGRO_L)
    p([(46, 43), (40, 46), (34, 53), (34, 55), (43, 50)], NEGRO_L)
    r(31, 52, 32, 71, BLANCO)
    px([(31, y) for y in range(54, 72, 3)], GRIS)
    for x in (25, 39):
        r(x, 50, x, 66, BLANCO)
        r(x, 67, x, 69, GRIS)

    # manos segun el gesto
    def brazo(pts):
        p(pts, NEGRO_L)

    if estado == "pensar":
        brazo([(40, 71), (36, 56), (31, 46), (38, 45), (46, 60), (50, 71)])
        r(29, 40, 37, 46, PIEL)
        r(29, 38, 31, 40, PIEL)
        d.line([(31, 43), (37, 43)], fill=PIEL_S)
        d.line([(32, 45), (37, 45)], fill=PIEL_S)
    elif estado == "senalar":
        brazo([(2, 71), (3, 50), (11, 47), (13, 60), (12, 71)])
        r(3, 40, 12, 48, PIEL)
        r(4, 28, 6, 40, PIEL)
        d.line([(7, 42), (7, 47)], fill=PIEL_S)
        d.line([(9, 42), (9, 47)], fill=PIEL_S)
        r(3, 48, 12, 49, BLANCO)
    elif estado == "saludar":
        brazo([(52, 71), (50, 54), (53, 44), (61, 44), (62, 60), (60, 71)])
        r(52, 36, 61, 43, PIEL)
        for x in (52, 55, 58):
            r(x, 29, x + 1, 36, PIEL)
        r(61, 31, 62, 37, PIEL)
        r(50, 39, 51, 41, PIEL)
        r(52, 43, 61, 44, BLANCO)
    elif estado == "duda":
        for x in (3, 51):
            brazo([(x + 1, 71), (x, 58), (x + 9, 58), (x + 8, 71)])
            r(x, 52, x + 9, 57, PIEL)
            d.line([(x + 3, 52), (x + 3, 55)], fill=PIEL_S)
            d.line([(x + 6, 52), (x + 6, 55)], fill=PIEL_S)

    return contorno(im)


def contorno(im):
    """Borde oscuro de 1 pixel alrededor de la figura."""
    a = im.load()
    fuera = []
    for y in range(ALTO):
        for x in range(ANCHO):
            if a[x, y][3] == 0 and any(
                0 <= x + i < ANCHO and 0 <= y + j < ALTO and a[x + i, y + j][3]
                for i, j in ((1, 0), (-1, 0), (0, 1), (0, -1))
            ):
                fuera.append((x, y))
    for x, y in fuera:
        a[x, y] = (11, 12, 16, 255)
    return im


if __name__ == "__main__":
    hoja = Image.new("RGBA", (ANCHO * len(GESTOS), ALTO * len(FILAS)), (0, 0, 0, 0))
    for x, gesto in enumerate(GESTOS):
        for y, (boca, parpadeo) in enumerate(FILAS):
            hoja.paste(dibujar(gesto, boca, parpadeo), (x * ANCHO, y * ALTO))
    salida = RAIZ / "web" / "img" / "avatar"
    salida.mkdir(parents=True, exist_ok=True)
    hoja.save(salida / "diego.png")
    print(salida / "diego.png")
