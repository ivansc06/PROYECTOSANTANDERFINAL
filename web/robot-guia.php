<?php
// Robot guía (regla R11 de docs/ESTRATEGIAS_VISUALES.md): el mismo dibujo que el robot del programa
// y el mismo gesto en todas las páginas (flota y saluda al segundo 1), con una frase de 8 palabras o menos.
// Tres usos:
//  - robot_guia(): el robot decorativo junto a un titular (el lector de pantalla lo salta).
//  - robot_mascota(): la mascota fija del pie (footer.php). En la portada crece al deslizar; en las demás
//    páginas del menú se asoma junto al título y, al bajar, salta a la esquina y abre el menú de páginas.
//  - robot_svg(): solo el dibujo (lo usa también titulo-pagina.php).
// Estilos en css/reels.css (.robot-guia) y css/inmersion.css (.robot-mascota); lógica en js/robot-mascota.js.

if (!function_exists("robot_svg")) {
    function robot_svg(string $clase = "robot-guia-dibujo"): string
    {
        return '<svg class="' . htmlspecialchars($clase, ENT_QUOTES) . '" viewBox="-26 -52 52 68" width="52" height="68" focusable="false" aria-hidden="true">'
            . '<g class="rg-cuerpo">'
            . '<ellipse class="rg-sombra" cx="0" cy="12" rx="15" ry="3.5"/>'
            . '<path class="rg-llama" d="M-5.5 4L0 13L5.5 4Z"/>'
            . '<path class="rg-brazo" d="M-13 -8q-8 2-9 9"/>'
            . '<path class="rg-brazo rg-brazo-saluda" d="M13 -8q8-2 10-9"/>'
            . '<rect class="rg-torso" x="-13" y="-13" width="26" height="18" rx="7"/>'
            . '<circle class="rg-nucleo" cx="0" cy="-4" r="3.4"/>'
            . '<line class="rg-antena" x1="0" y1="-37" x2="0" y2="-45"/>'
            . '<circle class="rg-luz" cx="0" cy="-47" r="3.6"/>'
            . '<rect class="rg-oreja" x="-22" y="-31" width="5" height="11" rx="2.5"/>'
            . '<rect class="rg-oreja" x="17" y="-31" width="5" height="11" rx="2.5"/>'
            . '<rect class="rg-cabeza" x="-18.5" y="-39" width="37" height="26" rx="10"/>'
            . '<rect class="rg-visor" x="-13.5" y="-34" width="27" height="15" rx="6.5"/>'
            . '<g class="rg-ojos"><rect x="-9" y="-31" width="5" height="7.5" rx="2.5"/><rect x="4" y="-31" width="5" height="7.5" rx="2.5"/></g>'
            . '<path class="rg-boca" d="M-3.2 -22q3.2 2.2 6.4 0"/>'
            . '</g></svg>';
    }
}

if (!function_exists("robot_guia")) {
    function robot_guia(string $frase, string $clase = ""): string
    {
        // si la página ya tiene el título de inmersión (titulo-pagina.php), el robot vive allí:
        // aquí solo se deja su frase para que la mascota la diga al saludar
        if (!empty($GLOBALS["tituloInmersionPintado"]) && strpos($clase, "robot-portada") === false) {
            return '<span class="robot-frase" data-frase="' . htmlspecialchars($frase, ENT_QUOTES) . '" hidden></span>';
        }
        return '<div class="robot-guia ' . htmlspecialchars($clase, ENT_QUOTES) . '" aria-hidden="true" data-reel-loop>'
            . robot_svg() . '<span class="robot-guia-bocadillo">' . htmlspecialchars($frase, ENT_QUOTES) . '</span></div>';
    }
}

if (!function_exists("robot_mascota")) {
    /**
     * Mascota fija con el menú de páginas.
     * $modo: "portada" (crece al deslizar) o "pagina" (se asoma, saluda y activa la inmersión).
     * Sin JS no se ve (lleva hidden): el menú de arriba sigue funcionando igual.
     */
    function robot_mascota(array $menu, string $actual, string $modo, string $raiz = ""): string
    {
        $frases = array(
            "programa.php" => "Sigue la ruta de los actos",
            "empresas.php" => "Elige un puesto y entra",
            "empresa.php" => "Visita su sala virtual",
            "concursos.php" => "Elige un vídeo y dale al play",
            "centros.php" => "Elige un centro y entra",
            "centro.php" => "Conoce este centro",
            "votar.php" => "Elige tu stand y vota",
            "foros.php" => "Así fue la feria anterior",
        );
        $frase = $modo === "portada" ? "¡Elige un puesto y entra!" : ($frases[$actual] ?? "Te enseño la feria");

        $enlaces = "";
        foreach ($menu as $archivo => $texto) {
            $actualAttr = $archivo === $actual ? ' aria-current="page"' : "";
            $enlaces .= '<li><a href="' . htmlspecialchars($raiz . $archivo, ENT_QUOTES) . '"' . $actualAttr . '>'
                . htmlspecialchars($texto, ENT_QUOTES) . '</a></li>';
        }

        return '<div class="robot-mascota" data-modo="' . htmlspecialchars($modo, ENT_QUOTES) . '" data-frase="' . htmlspecialchars($frase, ENT_QUOTES) . '" hidden>'
            . '<nav class="rm-menu" id="rm-menu" aria-label="Menú del robot guía" hidden>'
            . '<p class="rm-menu-titulo" aria-hidden="true">¿A dónde vamos?</p>'
            . '<ul>' . $enlaces . '</ul></nav>'
            . '<button type="button" class="rm-boton" aria-expanded="false" aria-controls="rm-menu">'
            . '<span class="visually-hidden">Robot guía: menú de páginas</span>'
            . '<span class="rm-bocadillo" aria-hidden="true">' . htmlspecialchars($frase, ENT_QUOTES) . '</span>'
            . '<span class="rm-robot">' . robot_svg("robot-guia-dibujo rm-dibujo") . '</span>'
            . '</button></div>';
    }
}
