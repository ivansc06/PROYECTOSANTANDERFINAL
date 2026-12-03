<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/consultas.php';

function agenda_bloques(): array
{
    global $programa;
    $filas = programa_listar();
    if ($filas) {
        return $filas;
    }

    $bloques = [];
    foreach ($programa as $b) {
        $bloques[] = [
            'id' => $b['id'], 'dia' => FECHA_FERIA, 'hora' => $b['hora'], 'hora_fin' => $b['fin'],
            'bloque' => $b['bloque'], 'titulo' => $b['titulo'], 'descripcion' => $b['descripcion'] ?? '',
            'centro_id' => null, 'centro_nombre' => null, 'sala_nombre' => $b['sala'] ?? '',
            'enlace_meet' => $b['enlace'] ?? '', 'enlace_externo' => null,
            'estado_confirmacion' => 'confirmado'
        ];
    }
    return $bloques;
}

function agenda_fecha(array $bloque, string $campo): DateTimeImmutable
{
    return new DateTimeImmutable($bloque['dia'] . ' ' . ($bloque[$campo] ?: $bloque['hora']), new DateTimeZone(FERIA_ZONA));
}

function agenda_titulo(array $bloque): string
{
    return $bloque['titulo'];
}
