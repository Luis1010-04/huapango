<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Desde dónde se hizo una acción que queda en la bitácora: una petición al API o un comando de
 * consola. Va en despues.origen (sin columna propia: no cambia el esquema). Todos los eventos de
 * acceso lo llevan (docs/DATABASE.md §4, bitacora).
 */
enum OrigenEvento: string
{
    case Api = 'api';
    case Consola = 'consola';
}
