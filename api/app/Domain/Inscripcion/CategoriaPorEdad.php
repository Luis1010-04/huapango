<?php

declare(strict_types=1);

namespace App\Domain\Inscripcion;

/**
 * Una categoría del concurso con su rango de edad (tabla categorias). Sin tope si $edadMax es nulo.
 */
final readonly class CategoriaPorEdad
{
    public function __construct(
        public string $clave,
        public string $nombre,
        public int $edadMin,
        public ?int $edadMax,
    ) {}

    /**
     * Si la edad cae en el rango, con los dos extremos incluidos. Acepta un promedio con decimales.
     */
    public function admite(int|float $edad): bool
    {
        return $edad >= $this->edadMin && ($this->edadMax === null || $edad <= $this->edadMax);
    }
}
