<?php

declare(strict_types=1);

namespace App\Actions\Acceso;

use App\Models\User;

/**
 * Resultado de un login correcto: el usuario (con su token actual ya asignado) y el token en texto
 * plano. Este es el único momento en que el token existe en claro; la base guarda su hash.
 */
final readonly class SesionIniciada
{
    public function __construct(
        public User $usuario,
        public string $token,
    ) {}
}
