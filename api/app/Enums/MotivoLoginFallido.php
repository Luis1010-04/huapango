<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Por qué falló un login. Solo va a la bitácora (columna motivo): al cliente siempre se le responde
 * lo mismo, para no revelar si el usuario existe.
 */
enum MotivoLoginFallido: string
{
    case PinIncorrecto = 'pin_incorrecto';
    case UsuarioInexistente = 'usuario_inexistente';
    case UsuarioInactivo = 'usuario_inactivo';
    case UsuarioBloqueado = 'usuario_bloqueado';
}
