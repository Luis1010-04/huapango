<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Acciones de la leyenda de la matriz de permisos (docs/SRS.md §7).
 */
enum Accion: string
{
    case Ver = 'ver';
    case Crear = 'crear';
    case Editar = 'editar';
    case Aprobar = 'aprobar';
    case Solicitar = 'solicitar';

    /**
     * Letra de la leyenda: V, C, E, A o S.
     */
    public function letra(): string
    {
        return match ($this) {
            self::Ver => 'V',
            self::Crear => 'C',
            self::Editar => 'E',
            self::Aprobar => 'A',
            self::Solicitar => 'S',
        };
    }

    public static function desdeLetra(string $letra): ?self
    {
        foreach (self::cases() as $accion) {
            if ($accion->letra() === $letra) {
                return $accion;
            }
        }

        return null;
    }
}
