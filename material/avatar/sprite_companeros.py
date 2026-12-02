"""Dibuja los avatares pixel art de Iván y David (64x72, fondo transparente).
Uso: python sprite_companeros.py   -> web/img/avatar/ivan.png y david.png
Misma hoja que diego.png: columnas = gestos, filas = boca cerrada, a medias, abierta y parpadeo.
"""
from pathlib import Path
from PIL import Image, ImageDraw

ANCHO, ALTO = 64, 72
RAIZ = Path(__file__).resolve().parents[2]

OJO, BLANCO_OJO, LABIO = "#2c1a12", "#f4ece6", "#a85a55"
BORDE = "#0b0c10"

# colores de cada persona: cambia aquí lo que no te cuadre
IVAN = dict(
    piel="#dfaa86", piel_s="#bc8465", piel_l="#ecc0a0",
    pelo="#261913", pelo_l="#4a3226", pelo_s="#150e0a",
    barba="#2b1c15",
    ropa="#f2efe8", ropa_s="#cfc9bd", ropa_l="#ffffff",
    ribete="#7a1f2e", insignia="#d4a62a",
    pendiente="#c9ced6",
)
DAVID = dict(
    piel="#efc2a2", piel_s="#cf9d80", piel_l="#f8d8bf",
    pelo="#1d1613", pelo_l="#3b2f29", pelo_s="#0f0b09",
    ropa="#a9aeb6", ropa_s="#868c96", ropa_l="#c9cdd3",
    cordon="#f2f2f2",
)

GESTOS = ["reposo", "pensar", "senalar", "saludar", "duda"]
FILAS = [("cerrada", False), ("media", False), ("abierta", False), ("cerrada", True)]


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


def manos(d, c, estado, manga, manga_borde):
    """Brazos y manos según el gesto (igual que en el sprite de Diego)."""
    r = lambda x1, y1, x2, y2, col: d.rectangle([x1, y1, x2, y2], fill=col)
    p = lambda pts, col: d.polygon(pts, fill=col)
    if estado == "pensar":
        p([(40, 71), (36, 56), (31, 46), (38, 45), (46, 60), (50, 71)], manga)
        r(29, 40, 37, 46, c["piel"])
        r(29, 38, 31, 40, c["piel"])
        d.line([(31, 43), (37, 43)], fill=c["piel_s"])
        d.line([(32, 45), (37, 45)], fill=c["piel_s"])
    elif estado == "senalar":
        p([(2, 71), (3, 50), (11, 47), (13, 60), (12, 71)], manga)
        r(3, 40, 12, 48, c["piel"])
        r(4, 28, 6, 40, c["piel"])
        d.line([(7, 42), (7, 47)], fill=c["piel_s"])
        d.line([(9, 42), (9, 47)], fill=c["piel_s"])
        r(3, 48, 12, 49, manga_borde)
    elif estado == "saludar":
        p([(52, 71), (50, 54), (53, 44), (61, 44), (62, 60), (60, 71)], manga)
        r(52, 36, 61, 43, c["piel"])
        for x in (52, 55, 58):
            r(x, 29, x + 1, 36, c["piel"])
        r(61, 31, 62, 37, c["piel"])
        r(50, 39, 51, 41, c["piel"])
        r(52, 43, 61, 44, manga_borde)
    elif estado == "duda":
        for x in (3, 51):
            p([(x + 1, 71), (x, 58), (x + 9, 58), (x + 8, 71)], manga)
            r(x, 52, x + 9, 57, c["piel"])
            d.line([(x + 3, 52), (x + 3, 55)], fill=c["piel_s"])
            d.line([(x + 6, 52), (x + 6, 55)], fill=c["piel_s"])


def cara(d, c, estado, boca, parpadeo, perilla):
    """Cara común: cuello, orejas, ojos, nariz y boca (la barba se añade aparte)."""
    r = lambda x1, y1, x2, y2, col: d.rectangle([x1, y1, x2, y2], fill=col)
    p = lambda pts, col: d.polygon(pts, fill=col)
    px = lambda lista, col: d.point(lista, fill=col)

    r(26, 34, 38, 43, c["piel_s"])
    r(18, 22, 20, 28, c["piel"])
    r(44, 22, 46, 28, c["piel"])
    px([(19, 24), (19, 25), (45, 24), (45, 25)], c["piel_s"])
    p([(21, 14), (43, 14), (43, 29), (41, 34), (36, 39), (28, 39), (23, 34), (21, 29)], c["piel"])
    d.line([(22, 29), (24, 34), (28, 38)], fill=c["piel_s"])
    r(29, 17, 35, 18, c["piel_l"])


def rasgos(d, c, estado, boca, parpadeo, bigote):
    r = lambda x1, y1, x2, y2, col: d.rectangle([x1, y1, x2, y2], fill=col)
    px = lambda lista, col: d.point(lista, fill=col)

    cd = -1 if estado == "duda" else 0
    r(24, 20, 29, 21, c["pelo_s"])
    r(35, 20 + cd, 40, 21 + cd, c["pelo_s"])
    for x in (25, 36):
        if parpadeo:
            r(x, 24, x + 3, 24, c["piel_s"])
        else:
            r(x, 23, x + 3, 24, BLANCO_OJO)
            mx = 2 if estado == "pensar" else 1
            r(x + mx, 23, x + mx + 1, 24, OJO)
            r(x, 22, x + 3, 22, c["piel_s"])
    r(31, 25, 32, 29, c["piel_l"])
    r(33, 26, 33, 29, c["piel_s"])
    r(30, 30, 33, 30, c["piel_s"])
    if bigote:
        px([(27, 32), (28, 32), (29, 32), (30, 32), (34, 32), (35, 32), (36, 32), (37, 32)], c["barba"])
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
        r(30, 34, 34, 34, c["piel_s"])


def ivan(estado, boca="cerrada", parpadeo=False):
    c = IVAN
    im = Image.new("RGBA", (ANCHO, ALTO), (0, 0, 0, 0))
    d = ImageDraw.Draw(im)
    r = lambda x1, y1, x2, y2, col: d.rectangle([x1, y1, x2, y2], fill=col)
    p = lambda pts, col: d.polygon(pts, fill=col)
    px = lambda lista, col: d.point(lista, fill=col)

    # camiseta blanca con ribete granate
    p([(6, 71), (8, 55), (13, 48), (22, 44), (42, 44), (51, 48), (56, 55), (58, 71)], c["ropa"])
    d.line([(21, 45), (13, 49), (9, 56), (8, 66)], fill=c["ribete"], width=1)
    d.line([(43, 45), (51, 49), (55, 56), (56, 66)], fill=c["ribete"], width=1)
    d.line([(22, 46), (14, 50), (10, 57), (9, 67)], fill=c["ropa_s"])
    d.line([(42, 46), (50, 50), (54, 57), (55, 67)], fill=c["ropa_s"])

    cara(d, c, estado, boca, parpadeo, False)

    # pendientes
    px([(18, 29), (18, 30), (46, 29), (46, 30)], c["pendiente"])

    # pelo rizado
    p([(19, 17), (19, 10), (23, 6), (30, 4), (39, 4), (45, 8), (45, 17), (40, 15), (24, 15)], c["pelo"])
    for cx, cy in [(20, 12), (23, 7), (28, 5), (33, 4), (38, 5), (43, 8), (44, 13)]:
        d.ellipse([cx - 3, cy - 3, cx + 2, cy + 2], fill=c["pelo"])
    for cx, cy in [(23, 15), (27, 16), (31, 15), (35, 16), (39, 15), (42, 16)]:
        d.ellipse([cx - 2, cy - 2, cx + 2, cy + 1], fill=c["pelo"])
    r(19, 16, 21, 22, c["pelo"])
    r(43, 16, 45, 22, c["pelo"])
    for x, y in [(23, 8), (28, 5), (34, 4), (39, 7), (26, 11), (32, 9), (37, 12), (22, 12), (30, 13), (42, 11)]:
        px([(x, y), (x + 1, y), (x - 1, y + 1)], c["pelo_l"])
    for x, y in [(25, 9), (31, 7), (36, 9), (29, 11), (40, 13), (24, 13), (34, 13), (41, 6)]:
        px([(x, y), (x, y + 1), (x + 1, y + 1)], c["pelo_s"])

    rasgos(d, c, estado, boca, parpadeo, True)
    # perilla
    r(30, 36 if boca != "abierta" else 37, 34, 38, c["barba"])
    px([(29, 37), (35, 37), (29, 38), (35, 38), (31, 39), (33, 39)], c["barba"])

    # cuello redondo granate y insignia dorada
    p([(24, 42), (29, 46), (35, 46), (40, 42), (38, 41), (35, 44), (29, 44), (26, 41)], c["ribete"])
    r(41, 56, 44, 60, c["insignia"])
    px([(42, 61), (43, 61)], c["insignia"])

    manos(d, c, estado, c["ropa"], c["ribete"])
    return contorno(im)


def david(estado, boca="cerrada", parpadeo=False):
    c = DAVID
    im = Image.new("RGBA", (ANCHO, ALTO), (0, 0, 0, 0))
    d = ImageDraw.Draw(im)
    r = lambda x1, y1, x2, y2, col: d.rectangle([x1, y1, x2, y2], fill=col)
    p = lambda pts, col: d.polygon(pts, fill=col)
    px = lambda lista, col: d.point(lista, fill=col)

    # capucha y sudadera gris
    p([(15, 41), (22, 36), (42, 36), (49, 41), (46, 50), (18, 50)], c["ropa_s"])
    p([(6, 71), (8, 55), (13, 48), (22, 44), (42, 44), (51, 48), (56, 55), (58, 71)], c["ropa"])
    d.line([(21, 45), (13, 49), (9, 56), (8, 66)], fill=c["ropa_l"], width=1)
    d.line([(43, 45), (51, 49), (55, 56), (56, 66)], fill=c["ropa_l"], width=1)
    d.line([(17, 55), (18, 71)], fill=c["ropa_s"])
    d.line([(47, 55), (46, 71)], fill=c["ropa_s"])

    cara(d, c, estado, boca, parpadeo, False)

    # cuello de la capucha por delante y cordones
    p([(18, 43), (24, 46), (30, 53), (30, 55), (21, 50)], c["ropa_s"])
    p([(46, 43), (40, 46), (34, 53), (34, 55), (43, 50)], c["ropa_s"])
    for x in (27, 37):
        r(x, 50, x + 1, 62, c["cordon"])
    px([(27, 63), (28, 63), (37, 63), (38, 63)], c["ropa_s"])
    r(31, 52, 32, 71, c["ropa_s"])

    # pelo liso de lado, con flequillo hasta media frente
    p([(19, 20), (19, 11), (23, 6), (30, 4), (39, 4), (45, 8), (45, 20), (43, 19), (42, 15), (22, 15), (21, 19)], c["pelo"])
    p([(21, 14), (43, 14), (43, 18), (38, 17), (33, 19), (26, 18), (21, 18)], c["pelo"])
    r(19, 16, 21, 23, c["pelo"])
    r(43, 16, 45, 23, c["pelo"])
    for x, y in [(24, 6), (29, 5), (35, 5), (40, 7), (26, 9), (32, 8), (38, 10), (23, 13), (41, 13)]:
        px([(x, y), (x + 1, y), (x + 1, y + 1)], c["pelo_l"])
    for x, y in [(27, 12), (33, 13), (37, 15), (24, 16), (30, 16)]:
        px([(x, y), (x + 1, y)], c["pelo_s"])

    rasgos(d, c, estado, boca, parpadeo, False)

    manos(d, c, estado, c["ropa_s"], c["ropa_l"])
    return contorno(im)


def hoja(funcion):
    h = Image.new("RGBA", (ANCHO * len(GESTOS), ALTO * len(FILAS)), (0, 0, 0, 0))
    for x, gesto in enumerate(GESTOS):
        for y, (boca, parpadeo) in enumerate(FILAS):
            h.paste(funcion(gesto, boca, parpadeo), (x * ANCHO, y * ALTO))
    return h


if __name__ == "__main__":
    salida = RAIZ / "web" / "img" / "avatar"
    salida.mkdir(parents=True, exist_ok=True)
    for nombre, f in (("ivan", ivan), ("david", david)):
        hoja(f).save(salida / (nombre + ".png"))
        print(salida / (nombre + ".png"))
