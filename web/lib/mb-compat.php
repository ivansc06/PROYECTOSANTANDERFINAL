<?php
// Compatibilidad para servidores SIN la extensión mbstring de PHP (el del centro no la tiene).
// Define solo las funciones mb_* que usa la web y solo si no existen: con mbstring instalado no hace nada.
// Trabajan en UTF-8 con expresiones regulares /u (PCRE), que sí está en cualquier PHP.

if (!function_exists("mb_strlen")) {
    function mb_strlen($texto, $codificacion = null)
    {
        $n = preg_match_all('/./us', (string) $texto);
        return $n === false ? strlen((string) $texto) : $n;
    }
}

if (!function_exists("mb_substr")) {
    function mb_substr($texto, $inicio, $longitud = null, $codificacion = null)
    {
        $letras = preg_split('//u', (string) $texto, -1, PREG_SPLIT_NO_EMPTY);
        if ($letras === false) {
            return substr((string) $texto, $inicio, $longitud ?? PHP_INT_MAX);
        }
        return implode("", array_slice($letras, $inicio, $longitud));
    }
}

/** Mayúsculas y minúsculas acentuadas del español (y algunas más) para strtolower/strtoupper. */
function mb_compat_pares(): array
{
    return [
        "Á" => "á", "À" => "à", "Â" => "â", "Ä" => "ä", "É" => "é", "È" => "è", "Ê" => "ê", "Ë" => "ë",
        "Í" => "í", "Ì" => "ì", "Î" => "î", "Ï" => "ï", "Ó" => "ó", "Ò" => "ò", "Ô" => "ô", "Ö" => "ö",
        "Ú" => "ú", "Ù" => "ù", "Û" => "û", "Ü" => "ü", "Ñ" => "ñ", "Ç" => "ç",
    ];
}

if (!function_exists("mb_strtolower")) {
    function mb_strtolower($texto, $codificacion = null)
    {
        return strtr(strtolower((string) $texto), mb_compat_pares());
    }
}

if (!function_exists("mb_strtoupper")) {
    function mb_strtoupper($texto, $codificacion = null)
    {
        return strtr(strtoupper((string) $texto), array_flip(mb_compat_pares()));
    }
}

if (!function_exists("mb_stripos")) {
    function mb_stripos($pajar, $aguja, $desde = 0, $codificacion = null)
    {
        $pajar = mb_strtolower($pajar);
        $aguja = mb_strtolower($aguja);
        $inicioBytes = strlen(mb_substr($pajar, 0, $desde));
        $pos = strpos($pajar, $aguja, $inicioBytes);
        return $pos === false ? false : mb_strlen(substr($pajar, 0, $pos));
    }
}

if (!function_exists("mb_strcut")) {
    // Corta por bytes sin partir una letra de varios bytes (para las líneas de 75 bytes del .ics).
    function mb_strcut($texto, $inicio, $longitud = null, $codificacion = null)
    {
        $texto = (string) $texto;
        $trozo = substr($texto, $inicio, $longitud ?? strlen($texto));
        $fin = strlen($trozo);
        // si el siguiente byte es de continuación (10xxxxxx), la última letra quedó partida: se quita entera
        while ($fin > 0 && isset($texto[$inicio + $fin]) && (ord($texto[$inicio + $fin]) & 0xC0) === 0x80) {
            $fin--;
        }
        return substr($trozo, 0, $fin);
    }
}
