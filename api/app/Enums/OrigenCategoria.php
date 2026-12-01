<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Quién fijó la categoría vigente de la pareja. Si fue el capturador, la observación es obligatoria.
 */
enum OrigenCategoria: string
{
    case Sistema = 'sistema';
    case Capturador = 'capturador';
}
