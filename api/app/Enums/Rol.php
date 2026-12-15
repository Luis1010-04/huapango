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
            self::EncargadoEvento, self::Organizador, self::Auditor, self::Cobrador => ['registro:leer'],
            default => [],
        };
    }

    /**
     * Campos que ve de las parejas que consulta (docs/SRS.md §7). Quien no las consulta tendría el
     * reducido: el perfil completo se da a propósito.
     */
    public function perfilDePareja(): PerfilDePareja
    {
        return match ($this) {
            self::Capturador, self::EncargadoEvento, self::Auditor => PerfilDePareja::Completo,
            default => PerfilDePareja::Reducido,
        };
    }

    /**
     * Si ve las parejas dadas de baja (docs/SRS.md §7). Para los demás roles no existen.
     */
    public function veParejasInactivas(): bool
    {
        return match ($this) {
            self::EncargadoEvento, self::Auditor => true,
            default => false,
        };
    }

    /**
     * Si el rol puede autorizar que se quite un bloqueo por intentos fallidos (docs/API.md §3: ADT y
     * ENC). Hoy solo lo usa el comando usuarios:desbloquear (--quien). La matriz del SRS §7 no tiene
     * una celda para esto: cuando exista el endpoint de desbloqueo, su permiso irá en la tabla central
     * (MatrizPermisos) y esta regla se reemplaza por ese permiso.
     */
    public function puedeAutorizarDesbloqueos(): bool
    {
        return match ($this) {
            self::AdministradorTecnico, self::EncargadoEvento => true,
            default => false,
        };
    }
}
