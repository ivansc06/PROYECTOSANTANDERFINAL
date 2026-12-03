<?php
// Título de página con el colegio La Salle Santo Ángel (Zaragoza) dibujado detrás de las letras.
// Dibujo propio en SVG, simplificado a partir de la fachada norte (bloque de 4 plantas con ventanas en
// rejilla, planta baja acristalada, el rótulo con la estrella y el ciprés de la entrada). Sin fotos.
// El robot guía se asoma por el tejado; al bajar, js/robot-mascota.js lo hace saltar a la esquina.
// Estilos en css/inmersion.css. Lo carga header.php, así que está en todas las páginas.
//
// Uso (cambiando solo la línea del título):
//   echo titulo_pagina('El <em>mercadillo</em> de empresas');
//   echo titulo_pagina('Programa de la feria', '', ['nivel' => 'h1', 'clase' => 'titulo-seccion']);
//   (en las páginas va con la etiqueta corta de PHP, como el robot_guia de antes)
// Opciones: nivel (h1|h2), clase (clases del título), id, atributos (texto ya seguro, p. ej. 'tabindex="-1"').
// En $titulo solo se permite <em> (palabra destacada); lo demás se escapa.

if (!function_exists("titulo_pagina")) {
    function titulo_colegio_svg(): string
    {
        static $svg = null;
        if ($svg !== null) {
            return $svg;
        }
        $rect = function (float $x, float $y, float $w, float $h): string {
            return "M{$x} {$y}h{$w}v{$h}h-{$w}z";
        };
        // 3 plantas de 20 ventanas; en la del medio, el rótulo ocupa las columnas 6 a 9
        $ventanas = "";
        $luces = "";
        foreach (array(24, 62, 100) as $fila => $y) {
            for ($i = 0; $i < 20; $i++) {
                if ($fila === 1 && $i >= 6 && $i <= 9) {
                    continue;
                }
                $d = $rect(87 + $i * 40, $y, 26, 26);
                // algunas ventanas encendidas (se ven en la inmersión): patrón fijo, no aleatorio
                if (($i * 7 + $fila * 3) % 5 === 0) {
                    $luces .= $d;
                } else {
                    $ventanas .= $d;
                }
            }
        }
        $pilares = "";
        foreach (array(240, 400, 560, 720) as $x) {
            $pilares .= $rect($x - 3, 14, 6, 124);
        }
        $cristales = "";
        for ($i = 0; $i < 20; $i++) {
            if ($i === 4 || $i === 13) {
                continue; // puertas
            }
            $cristales .= $rect(87 + $i * 40, 146, 26, 26);
        }
        $puertas = $rect(244, 142, 34, 36) . $rect(604, 142, 34, 36);
        // estrella de cinco puntas del rótulo (centro 352,75)
        $estrella = "";
        for ($k = 0; $k < 10; $k++) {
            $r = $k % 2 === 0 ? 15 : 6.2;
            $a = -M_PI / 2 + $k * M_PI / 5;
            $estrella .= ($k === 0 ? "M" : "L") . round(352 + $r * cos($a), 1) . " " . round(75 + $r * sin($a), 1);
        }
        $estrella .= "Z";

        $svg = '<svg class="ti-colegio" viewBox="0 0 900 180" preserveAspectRatio="xMinYMax meet" focusable="false" aria-hidden="true">'
            . '<path class="tc-arbol" d="M44 22C66 64 74 118 66 162H22C14 118 22 64 44 22Z"/>'
            . '<rect class="tc-muro" x="80" y="14" width="800" height="164"/>'
            . '<rect class="tc-cornisa" x="74" y="8" width="812" height="8" rx="2"/>'
            . '<path class="tc-pilar" d="' . $pilares . '"/>'
            . '<path class="tc-ventana" d="' . $ventanas . '"/>'
            . '<path class="tc-luz" d="' . $luces . '"/>'
            . '<rect class="tc-rotulo-fondo" x="326" y="60" width="148" height="30" rx="4"/>'
            . '<path class="tc-estrella" d="' . $estrella . '"/>'
            . '<path class="tc-rotulo" d="M374 68h62v6h-62zM374 79h86v5h-86z"/>'
            . '<rect class="tc-bajo" x="80" y="138" width="800" height="40"/>'
            . '<path class="tc-cristal" d="' . $cristales . '"/>'
            . '<path class="tc-puerta" d="' . $puertas . '"/>'
            . '<path class="tc-suelo" d="M0 178.5H900"/>'
            . '</svg>';
        return $svg;
    }

    function titulo_pagina(string $titulo, string $subtitulo = "", array $op = array()): string
    {
        $GLOBALS["tituloInmersionPintado"] = true;
        $nivel = ($op["nivel"] ?? "h2") === "h1" ? "h1" : "h2";
        $clase = trim("titulo-pagina " . ($op["clase"] ?? "titulo-seccion titular-reel"));
        $id = isset($op["id"]) ? ' id="' . htmlspecialchars($op["id"], ENT_QUOTES) . '"' : "";
        $atributos = isset($op["atributos"]) ? " " . $op["atributos"] : "";
        // solo <em> sobrevive al escape
        $texto = str_replace(array("&lt;em&gt;", "&lt;/em&gt;"), array("<em>", "</em>"), htmlspecialchars($titulo, ENT_QUOTES));

        // la escena tiene la proporción del dibujo (5:1): así el robot siempre cae sobre el tejado
        $html = '<div class="titulo-inmersion">'
            . '<span class="ti-escena" aria-hidden="true">' . titulo_colegio_svg()
            . '<span class="ti-robot">' . (function_exists("robot_svg") ? robot_svg("robot-guia-dibujo ti-robot-dibujo") : "") . '</span></span>'
            . "<{$nivel} class=\"" . htmlspecialchars($clase, ENT_QUOTES) . "\"{$id}{$atributos}>{$texto}</{$nivel}>"
            . '</div>';
        if ($subtitulo !== "") {
            $html .= '<p class="reel-sub">' . htmlspecialchars($subtitulo, ENT_QUOTES) . '</p>';
        }
        return $html;
    }
}
