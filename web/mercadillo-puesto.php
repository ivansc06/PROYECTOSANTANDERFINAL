<?php
// Puestos del mercadillo de empresas (empresas.php y empresa.php).
// Cada puesto se dibuja en SVG con una proyección isométrica propia:
// x va hacia abajo a la derecha, y hacia abajo a la izquierda y z hacia arriba.
// El dibujo va en capas para animar solo con transform (toldo, muñeco y monedas)
// y es decorativo (aria-hidden): el contenido real va en HTML.

const MC_ANCHO = 240;   // viewBox
const MC_ALTO = 262;
const MC_ESCALA = 12;   // píxeles por unidad
const MC_CX = 120;      // origen (esquina del fondo, a ras de suelo)
const MC_CY = 135;

// punto 3D -> punto 2D
function mc_xy($x, $y, $z) {
    return array(MC_CX + ($x - $y) * 0.8660254 * MC_ESCALA, MC_CY + ($x + $y) * 0.5 * MC_ESCALA - $z * MC_ESCALA);
}

function mc_p($x, $y, $z) {
    $p = mc_xy($x, $y, $z);
    return round($p[0], 1) . "," . round($p[1], 1);
}

function mc_poli($puntos, $clase) {
    $texto = array();
    foreach ($puntos as $q) {
        $texto[] = mc_p($q[0], $q[1], $q[2]);
    }
    return '<polygon class="' . $clase . '" points="' . implode(" ", $texto) . '"/>';
}

// caja: solo las tres caras que se ven (arriba, la de +x y la de +y)
function mc_caja($x0, $x1, $y0, $y1, $z0, $z1, $arriba, $caraX, $caraY) {
    return mc_poli(array(array($x0, $y1, $z0), array($x1, $y1, $z0), array($x1, $y1, $z1), array($x0, $y1, $z1)), $caraY)
        . mc_poli(array(array($x1, $y0, $z0), array($x1, $y1, $z0), array($x1, $y1, $z1), array($x1, $y0, $z1)), $caraX)
        . mc_poli(array(array($x0, $y0, $z1), array($x1, $y0, $z1), array($x1, $y1, $z1), array($x0, $y1, $z1)), $arriba);
}

// color pastel según el sector (palabras clave; si no encaja, uno fijo por el nombre del sector)
function mc_color($sector) {
    $s = html_entity_decode($sector, ENT_QUOTES, "UTF-8");
    $reglas = array(
        "azul" => array("servicio", "gestor", "asesor", "tecnolog", "software", "digital", "informát", "informat", "app", "educa", "formación", "robót", "datos"),
        "verde" => array("sostenib", "eco", "ambient", "energ", "agr", "jardin", "reciclaj"),
        "rosa" => array("marketing", "publicidad", "comunicación", "redes", "moda", "belleza", "event"),
        "naranja" => array("hostel", "restaur", "cafeter", "aliment", "comida", "gastronom", "panader"),
        "turquesa" => array("deporte", "salud", "turismo", "bienestar", "ocio", "viaje", "automat", "industri", "automoc", "mecán", "electr"),
        "morado" => array("diseño", "arte", "artesan", "creativ", "audiovisual", "música", "foto"),
        "amarillo" => array("transporte", "logíst", "logist", "comercio", "venta", "finanz", "inmobil"),
    );
    foreach ($reglas as $color => $palabras) {
        foreach ($palabras as $palabra) {
            if (preg_match('~' . preg_quote($palabra, '~') . '~iu', $s)) {
                return $color;
            }
        }
    }
    $colores = array_keys($reglas);
    $s = function_exists("mb_strtolower") ? mb_strtolower($s, "UTF-8") : strtolower($s);
    return $colores[crc32($s) % count($colores)];
}

// puestos anfitriones: La Salle Santo Ángel (Zaragoza) y La Salle Santander
function mc_anfitrion($centro) {
    $c = html_entity_decode($centro, ENT_QUOTES, "UTF-8");
    return preg_match('/santo [aá]ngel|santander/iu', $c) === 1;
}

// cartel del puesto: emblema (logo o siglas) y nombre.
// $titulo: etiqueta del título ("h3") o "" si es decorativo (la ficha ya tiene su h2)
function mc_cartel($empresa, $titulo, $enlace) {
    $logo = $empresa["logo"] != "" && file_exists(RUTA_WEB . CARPETA_IMG . $empresa["logo"]);
    $html = '<div class="puesto-cartel"' . ($titulo == "" ? ' aria-hidden="true"' : "") . '>';
    $html .= '<span class="puesto-emblema">';
    $html .= $logo ? '<img src="' . CARPETA_IMG . $empresa["logo"] . '" alt="" width="34" height="34">' : '<span>' . $empresa["siglas"] . '</span>';
    $html .= '</span>';
    if ($titulo == "") {
        $html .= '<span class="puesto-nombre">' . $empresa["nombre"] . '</span>';
    } else {
        $html .= '<' . $titulo . ' class="puesto-nombre"><a href="' . $enlace . '">' . $empresa["nombre"] . '</a></' . $titulo . '>';
    }
    return $html . '</div>';
}

// escena isométrica del puesto (decorativa). $n varía pelo, piel y ritmo de las animaciones.
function mc_escena($n) {
    static $pelos = array("#5a3b2e", "#2e2a35", "#c7742f", "#e2b04a", "#8a4a2b", "#3b4a6b");
    static $pieles = array("#ffd9bd", "#f3c19d", "#d99a6c", "#ffe1c9", "#b97850", "#f6cba8");
    $pelo = $pelos[$n % count($pelos)];
    $piel = $pieles[($n * 7 + 3) % count($pieles)];
    $vb = 'viewBox="0 0 ' . MC_ANCHO . ' ' . MC_ALTO . '" aria-hidden="true" focusable="false"';

    // 1. fondo: tarima, paredes en corte, pizarra con barras, estante y toldo a rayas
    $f = mc_caja(-0.6, 10.4, -0.6, 10.4, 0, 1, "c-suelo", "c-lado-x", "c-lado-y");
    $a = mc_xy(5.5, 5.6, 1);
    $f .= '<ellipse class="c-alfombra" cx="' . round($a[0], 1) . '" cy="' . round($a[1], 1) . '" rx="44" ry="25"/>';
    // pared izquierda (plano x = 0) y derecha (plano y = 0), con grosor
    $f .= mc_caja(-0.6, 0, -0.6, 10.4, 1, 7.6, "c-pared-top", "c-pared-izq", "c-pared-canto");
    $f .= mc_caja(0, 10.4, -0.6, 0, 1, 7.6, "c-pared-top", "c-pared-canto", "c-pared-der");
    // pizarra con un gráfico de barras en la pared izquierda
    $f .= mc_poli(array(array(0.02, 2.4, 3.3), array(0.02, 7.8, 3.3), array(0.02, 7.8, 6.5), array(0.02, 2.4, 6.5)), "c-pizarra");
    $barras = array(array(3.1, 4.9, "c-barra-1"), array(4.6, 5.9, "c-barra-2"), array(6.1, 5.3, "c-barra-3"));
    foreach ($barras as $b) {
        $f .= mc_poli(array(array(0.04, $b[0], 3.8), array(0.04, $b[0] + 1, 3.8), array(0.04, $b[0] + 1, $b[1]), array(0.04, $b[0], $b[1])), $b[2]);
    }
    // estante con cajas de colores en la pared derecha
    $f .= mc_caja(1.2, 9.4, 0, 1.2, 4.1, 4.45, "c-madera-t", "c-madera-x", "c-madera-y");
    $cajas = array(array(1.7, 3.1, "coral"), array(3.8, 5.0, "turq"), array(5.6, 7.3, "amar"), array(7.8, 8.9, "azul"));
    foreach ($cajas as $k => $c) {
        $alto = 4.45 + 0.9 + (($n + $k) % 3) * 0.35;
        $f .= mc_caja($c[0], $c[1], 0.15, 1.0, 4.45, $alto, "g-" . $c[2] . "-t", "g-" . $c[2] . "-x", "g-" . $c[2] . "-y");
    }
    // toldo a rayas sobre la pared derecha (inclinado hacia delante)
    $rayas = 6;
    for ($i = 0; $i < $rayas; $i++) {
        $xa = 10.4 * $i / $rayas;
        $xb = 10.4 * ($i + 1) / $rayas;
        $f .= mc_poli(array(array($xa, 0, 7.6), array($xb, 0, 7.6), array($xb, 3.6, 6.3), array($xa, 3.6, 6.3)), $i % 2 ? "c-toldo-b" : "c-toldo");
    }
    $f .= mc_poli(array(array(10.4, 0, 7.6), array(10.4, 3.6, 6.3), array(10.4, 3.6, 6.05), array(10.4, 0, 7.35)), "c-toldo-canto");

    // 2. faldón del toldo con ondas: pares e impares en capas distintas para que ondeen a destiempo
    $faldon = array("", "");
    for ($i = 0; $i < $rayas; $i++) {
        $xa = 10.4 * $i / $rayas;
        $xb = 10.4 * ($i + 1) / $rayas;
        $xm = ($xa + $xb) / 2;
        $faldon[$i % 2] .= '<path class="' . ($i % 2 ? "c-toldo-b" : "c-toldo") . '" d="M' . mc_p($xa, 3.6, 6.7) . " L" . mc_p($xb, 3.6, 6.7)
            . " L" . mc_p($xb, 3.6, 5.85) . " Q" . mc_p($xm, 3.6, 4.95) . " " . mc_p($xa, 3.6, 5.85) . ' Z"/>';
    }
    for ($i = 0; $i < 2; $i++) {
        $ya = 1.8 * $i;
        $yb = 1.8 * ($i + 1);
        $za = 7.6 - $ya / 3.6 * 1.3;
        $zb = 7.6 - $yb / 3.6 * 1.3;
        $faldon[($i + 1) % 2] .= '<path class="' . ($i % 2 ? "c-toldo" : "c-toldo-b") . '" d="M' . mc_p(10.4, $ya, $za) . " L" . mc_p(10.4, $yb, $zb)
            . " L" . mc_p(10.4, $yb, $zb - 0.45) . " Q" . mc_p(10.4, ($ya + $yb) / 2, ($za + $zb) / 2 - 1.3) . " " . mc_p(10.4, $ya, $za - 0.45) . ' Z"/>';
    }

    // 3. muñeco detrás del mostrador (dibujo plano, mirando al frente)
    $m = mc_xy(5.0, 4.9, 1);
    $mx = round($m[0], 1);
    $my = round($m[1], 1);
    $mu = '<g class="mc-cuerpo">'
        . '<rect class="c-camisa" x="' . ($mx - 14) . '" y="' . ($my - 44) . '" width="28" height="48" rx="13"/>'
        . '<path class="c-delantal" d="M' . ($mx - 8) . ' ' . ($my - 30) . ' h16 v26 h-16 z"/>'
        . '<rect class="mc-brazo" style="fill:' . $piel . '" x="' . ($mx + 10) . '" y="' . ($my - 40) . '" width="7" height="20" rx="3.5"/>'
        . '<circle cx="' . $mx . '" cy="' . ($my - 52) . '" r="11.5" style="fill:' . $piel . '"/>'
        . '<path style="fill:' . $pelo . '" d="M' . ($mx - 11.5) . ' ' . ($my - 53) . ' a11.5 11.5 0 0 1 23 0 q-6 -4 -12 -3 q-6 1 -11 3 z"/>'
        . '<circle class="c-ojo" cx="' . ($mx - 4) . '" cy="' . ($my - 51) . '" r="1.6"/><circle class="c-ojo" cx="' . ($mx + 4) . '" cy="' . ($my - 51) . '" r="1.6"/>'
        . '<ellipse class="c-moflete" cx="' . ($mx - 7) . '" cy="' . ($my - 47.5) . '" rx="2.4" ry="1.5"/><ellipse class="c-moflete" cx="' . ($mx + 7) . '" cy="' . ($my - 47.5) . '" rx="2.4" ry="1.5"/>'
        . '<path class="c-boca" d="M' . ($mx - 2.5) . ' ' . ($my - 46.5) . ' q2.5 2.2 5 0"/>'
        . '</g>';

    // 4. delante: mostrador, caja registradora, poste del toldo y maceta
    $d = mc_caja(9.9, 10.3, 3.1, 3.5, 1, 6.4, "c-poste", "c-poste", "c-poste-y");
    $d .= mc_caja(1.4, 9.2, 6.6, 8.8, 1, 3.7, "c-mostrador-t", "c-mostrador-x", "c-mostrador-y");
    $d .= mc_poli(array(array(1.4, 8.8, 2.85), array(9.2, 8.8, 2.85), array(9.2, 8.8, 3.2), array(1.4, 8.8, 3.2)), "c-raya");
    $d .= mc_poli(array(array(9.2, 6.6, 2.85), array(9.2, 8.8, 2.85), array(9.2, 8.8, 3.2), array(9.2, 6.6, 3.2)), "c-raya");
    $d .= mc_caja(6.4, 8.2, 6.9, 8.3, 3.7, 4.6, "g-azul-t", "g-azul-x", "g-azul-y");
    $d .= mc_poli(array(array(6.6, 7.1, 4.6), array(8.0, 7.1, 4.6), array(8.0, 7.1, 5.3), array(6.6, 7.1, 5.3)), "g-amar-t");
    $d .= mc_caja(0.15, 1.45, 8.9, 10.2, 1, 2.1, "c-maceta-t", "c-maceta-x", "c-maceta-y");
    $h = mc_xy(0.8, 9.55, 2.9);
    $d .= '<circle class="c-hoja" cx="' . round($h[0] - 5, 1) . '" cy="' . round($h[1] + 2, 1) . '" r="8"/>'
        . '<circle class="c-hoja-b" cx="' . round($h[0] + 5, 1) . '" cy="' . round($h[1] + 1, 1) . '" r="7.5"/>'
        . '<circle class="c-hoja" cx="' . round($h[0], 1) . '" cy="' . round($h[1] - 6, 1) . '" r="8.5"/>';

    // monedas encima del mostrador (HTML, para animarlas en su propia capa)
    $monedas = "";
    foreach (array(array(2.9, 7.5), array(4.3, 7.9)) as $k => $q) {
        $c = mc_xy($q[0], $q[1], 3.7);
        $monedas .= '<span class="moneda anim" style="left:' . round($c[0] / MC_ANCHO * 100, 1) . '%;top:' . round($c[1] / MC_ALTO * 100, 1) . '%;--r:' . round(($n % 5) * 0.23 + $k * 0.45, 2) . 's"></span>';
    }

    $ritmo = ' style="--r:' . round(($n % 7) * 0.31, 2) . 's"';
    return '<div class="puesto-escena" aria-hidden="true"' . $ritmo . '>'
        . '<span class="puesto-sombra"></span>'
        . '<div class="puesto-cuerpo">'
        . '<svg class="capa" ' . $vb . '>' . $f . '</svg>'
        . '<svg class="capa anim capa-ola" ' . $vb . '>' . $faldon[0] . '</svg>'
        . '<svg class="capa anim capa-ola capa-ola-b" ' . $vb . '>' . $faldon[1] . '</svg>'
        . '<svg class="capa anim capa-muneco" ' . $vb . '>' . $mu . '</svg>'
        . '<svg class="capa" ' . $vb . '>' . $d . '</svg>'
        . $monedas
        . '</div></div>';
}
