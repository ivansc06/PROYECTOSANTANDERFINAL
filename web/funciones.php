<?php
// funciones que usan varias paginas

// lee centros.txt: una linea por centro
// nombre|ciudad|descripcion|siglas|URL|imagen (las lineas con # son comentarios)
function leerCentros() {
    $centros = array();
    $lineas = @file(FICHERO_CENTROS, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lineas === false) {
        return $centros;
    }
    foreach ($lineas as $linea) {
        $linea = trim($linea);
        if ($linea == "" || $linea[0] == "#") {
            continue;
        }
        $campos = array_map("trim", explode("|", $linea));
        // 6 columnas (formato antiguo) u 8 (con proyecto real y fuente)
        if (count($campos) < 6 || count($campos) > 8 || $campos[0] == "") {
            continue;
        }
        $campos = array_pad($campos, 8, "");
        // proyecto real de alumnos: solo http o https; si no, queda vacio
        $proyecto = $campos[6];
        if (!filter_var($proyecto, FILTER_VALIDATE_URL) || !preg_match("#^https?://#i", $proyecto)) {
            $proyecto = "";
        }
        // solo enlaces http o https; si no, se deja como "#"
        $url = $campos[4];
        if (!filter_var($url, FILTER_VALIDATE_URL) || !preg_match("#^https?://#i", $url)) {
            $url = "#";
        }
        $centros[] = array(
            "nombre" => htmlspecialchars($campos[0]),
            "ciudad" => htmlspecialchars($campos[1]),
            "info" => htmlspecialchars($campos[2]),
            "siglas" => htmlspecialchars($campos[3]),
            "url" => htmlspecialchars($url),
            "imagen" => basename($campos[5])
        );
    }
    return $centros;
}

// ciudades sin repetir, en orden alfabetico
function leerCiudades($centros) {
    $ciudades = array();
    foreach ($centros as $centro) {
        if ($centro["ciudad"] != "" && !in_array($centro["ciudad"], $ciudades)) {
            $ciudades[] = $centro["ciudad"];
        }
    }
    sort($ciudades);
    return $ciudades;
}

// lee empresas.txt: una linea por empresa SIMULADA
// nombre|sector|descripcion|centro|logo|sala virtual|proyecto de los alumnos|fuente
// (las dos ultimas son opcionales; las lineas con # son comentarios)
// el id de cada empresa es su numero de linea valida (1, 2, 3...)
function leerEmpresas() {
    $empresas = array();
    $lineas = @file(FICHERO_EMPRESAS, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lineas === false) {
        return $empresas;
    }
    foreach ($lineas as $linea) {
        $linea = trim($linea);
        if ($linea == "" || $linea[0] == "#") {
            continue;
        }
        $campos = array_map("trim", explode("|", $linea));
        if (count($campos) < 6 || count($campos) > 8 || $campos[0] == "") {
            continue;
        }
        // solo enlaces http o https; si no, se deja como "#" (enlace por confirmar)
        $sala = $campos[5];
        if (!filter_var($sala, FILTER_VALIDATE_URL) || !preg_match("#^https?://#i", $sala)) {
            $sala = "#";
        }
        // proyecto real de los alumnos (opcional): mismo filtro, vacio si no vale
        $proyecto = isset($campos[6]) ? $campos[6] : "";
        if (!filter_var($proyecto, FILTER_VALIDATE_URL) || !preg_match("#^https?://#i", $proyecto)) {
            $proyecto = "";
        }
        $fuente = isset($campos[7]) ? $campos[7] : "";
        preg_match('/^.{1,2}/u', $campos[0], $inicioNombre);
        $siglas = $inicioNombre[0] ?? "";
        $siglas = function_exists("mb_strtoupper") ? mb_strtoupper($siglas, "UTF-8") : strtoupper($siglas);
        $empresas[] = array(
            "id" => count($empresas) + 1,
            "nombre" => htmlspecialchars($campos[0]),
            "sector" => htmlspecialchars($campos[1]),
            "info" => htmlspecialchars($campos[2]),
            "centro" => htmlspecialchars($campos[3]),
            "logo" => basename($campos[4]),
            "sala" => htmlspecialchars($sala),
            "proyecto" => htmlspecialchars($proyecto),
            "fuente" => htmlspecialchars($fuente),
            "siglas" => htmlspecialchars($siglas)
        );
    }
    return $empresas;
}

// una empresa por su id, o null si no existe
function buscarEmpresa($id) {
    foreach (leerEmpresas() as $empresa) {
        if ($empresa["id"] == $id) {
            return $empresa;
        }
    }
    return null;
}

// fecha y hora del evento en formato de calendario (UTC): 20270203T090000Z
function fechaCalendario($fecha, $hora) {
    $d = new DateTime($fecha . " " . $hora . ":00", new DateTimeZone("Europe/Madrid"));
    $d->setTimezone(new DateTimeZone("UTC"));
    return $d->format("Ymd\THis\Z");
}
