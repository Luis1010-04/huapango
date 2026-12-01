<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Borrado lógico de la pareja: una inactiva conserva sus datos y libera su número de tarjeta.
 */
enum EstadoPareja: string
{
    case Activa = 'activa';
    case Inactiva = 'inactiva';
}
