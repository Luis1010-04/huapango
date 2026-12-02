<?php

declare(strict_types=1);

namespace App\Domain\Acceso;

use App\Enums\Accion;
use App\Enums\Modulo;
use InvalidArgumentException;

/**
 * Un permiso es una acción sobre un módulo de la matriz del SRS §7. Su clave
 * (inscripciones.crear) es el nombre del Gate y el parámetro del middleware "permiso".
 */
final readonly class Permiso
{
    public function __construct(
        public Modulo $modulo,
        public Accion $accion,
    ) {}

    public static function de(Modulo $modulo, Accion $accion): self
    {
        return new self($modulo, $accion);
    }

    /**
     * @throws InvalidArgumentException si la clave no corresponde a un módulo y una acción.
     */
    public static function desdeClave(string $clave): self
    {
        [$modulo, $accion] = array_pad(explode('.', $clave, 2), 2, '');
        $modulo = Modulo::tryFrom($modulo);
        $accion = Accion::tryFrom($accion);

        if ($modulo === null || $accion === null) {
            throw new InvalidArgumentException(
                "Permiso desconocido: «{$clave}». Se espera <módulo>.<acción>, por ejemplo inscripciones.crear.",
            );
        }

        return new self($modulo, $accion);
    }

    /**
     * Todos los permisos posibles: cada módulo con cada acción.
     *
     * @return list<self>
     */
    public static function todos(): array
    {
        $permisos = [];

        foreach (Modulo::cases() as $modulo) {
            foreach (Accion::cases() as $accion) {
                $permisos[] = new self($modulo, $accion);
            }
        }

        return $permisos;
    }

    public function clave(): string
    {
        return "{$this->modulo->value}.{$this->accion->value}";
    }
}
