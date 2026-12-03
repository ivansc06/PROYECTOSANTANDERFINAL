<?php
require_once __DIR__ . '/lib/agenda.php';

$bloques = agenda_bloques();
if (isset($_GET['id'])) {
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    $bloques = array_filter($bloques, fn($b) => (int) $b['id'] === $id);
    if (!$bloques) {
        http_response_code(404);
        exit('Actividad no encontrada.');
    }
}

function textoIcs(string $valor): string
{
    return str_replace(["\\", ";", ",", "\r\n", "\r", "\n"], ["\\\\", "\\;", "\\,", "\\n", "\\n", "\\n"], $valor);
}

$lineas = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//La Salle Business Match 2027//ES', 'CALSCALE:GREGORIAN'];
$utc = new DateTimeZone('UTC');
foreach ($bloques as $b) {
    $lineas[] = 'BEGIN:VEVENT';
    $lineas[] = 'UID:programa-' . $b['id'] . '@businessmatch2027';
    $lineas[] = 'DTSTAMP:' . gmdate('Ymd\THis\Z');
    $lineas[] = 'DTSTART:' . agenda_fecha($b, 'hora')->setTimezone($utc)->format('Ymd\THis\Z');
    if ($b['hora_fin']) $lineas[] = 'DTEND:' . agenda_fecha($b, 'hora_fin')->setTimezone($utc)->format('Ymd\THis\Z');
    $lineas[] = 'SUMMARY:' . textoIcs(agenda_titulo($b));
    $lineas[] = 'STATUS:' . ($b['estado_confirmacion'] === 'confirmado' ? 'CONFIRMED' : 'TENTATIVE');
    if (!empty($b['descripcion'])) $lineas[] = 'DESCRIPTION:' . textoIcs($b['descripcion']);
    if (url_http_valida((string) $b['enlace_meet'])) $lineas[] = 'LOCATION:' . textoIcs($b['enlace_meet']);
    elseif (!empty($b['sala_nombre'])) $lineas[] = 'LOCATION:' . textoIcs($b['sala_nombre'] . ' · ' . TITULO);
    $lineas[] = 'END:VEVENT';
}
$lineas[] = 'END:VCALENDAR';
header('Content-Type: text/calendar; charset=utf-8');
header('Content-Disposition: attachment; filename="businessmatch-programa.ics"');
foreach ($lineas as $linea) {
    while (strlen($linea) > 75) {
        $trozo = mb_strcut($linea, 0, 75, 'UTF-8');
        echo $trozo . "\r\n";
        $linea = ' ' . substr($linea, strlen($trozo));
    }
    echo $linea . "\r\n";
}
