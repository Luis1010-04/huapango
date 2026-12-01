<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Los ocho roles del sistema (docs/SRS.md §3). El valor es el que guarda users.role.
 */
enum Rol: string
{
    case AdministradorTecnico = 'administrador_tecnico';
    case EncargadoEvento = 'encargado_evento';
    case Organizador = 'organizador';
    case Auditor = 'auditor';
    case Jurado = 'jurado';
    case MaestroCeremonia = 'maestro_ceremonia';
    case Capturador = 'capturador';
    case Cobrador = 'cobrador';

    /**
     * Solo el capturador opera en una mesa (la base lo exige con users_capturador_mesa_check).
     */
    public function requiereMesa(): bool
    {
        return $this === self::Capturador;
    }

    /**
     * Habilidades del token de Sanctum en el ciclo 1 (docs/API.md §6).
     *
     * @return list<string>
     */
    public function habilidades(): array
    {
        return match ($this) {
            self::Capturador => ['registro:leer', 'registro:escribir'],
            default => [],
        };
    }
}
