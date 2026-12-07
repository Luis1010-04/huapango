<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Eventos de la inscripción en la bitácora (columna accion; docs/DATABASE.md §4, bitacora).
 */
enum EventoInscripcion: string
{
    case ParejaRegistrada = 'inscripcion.pareja_registrada';
}
