<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Eventos de acceso que se escriben en la bitácora (columna accion). Nunca llevan el PIN ni el token.
 */
enum EventoAcceso: string
{
    case LoginExitoso = 'acceso.login_exitoso';
    case LoginFallido = 'acceso.login_fallido';
    case Bloqueo = 'acceso.bloqueo';
    case Desbloqueo = 'acceso.desbloqueo';
    case Logout = 'acceso.logout';
}
