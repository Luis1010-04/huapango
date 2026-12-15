<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Cuánto ve un rol de las parejas que consulta (docs/SRS.md §7, "Consulta de parejas"; docs/API.md
 * §4.2). Lo decide Rol::perfilDePareja().
 */
enum PerfilDePareja
{
    /** Todos los campos. */
    case Completo;

    /** Sin teléfono, observaciones, observación de la categoría, quién registró, documentos ni firma de tutor. */
    case Reducido;

    public function esCompleto(): bool
    {
        return $this === self::Completo;
    }
}
