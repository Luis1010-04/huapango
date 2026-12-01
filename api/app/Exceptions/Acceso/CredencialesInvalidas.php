<?php

declare(strict_types=1);

namespace App\Exceptions\Acceso;

use App\Exceptions\ProblemaHttp;

/**
 * 401 del login. Es la misma respuesta para usuario inexistente, usuario inactivo y PIN incorrecto:
 * no revela si el usuario existe.
 */
final class CredencialesInvalidas extends ProblemaHttp
{
    public function __construct()
    {
        parent::__construct(401, 'credenciales_invalidas', 'Credenciales inválidas', 'Usuario o PIN incorrectos.');
    }
}
