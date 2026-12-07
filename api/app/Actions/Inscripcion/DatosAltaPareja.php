<?php

declare(strict_types=1);

namespace App\Actions\Inscripcion;

/**
 * Datos del alta de una pareja (POST /parejas, docs/API.md §4), ya validados.
 */
final readonly class DatosAltaPareja
{
    /**
     * @param  array{0: DatosIntegrante, 1: DatosIntegrante}  $integrantes  en el orden recibido (posición 1 y 2)
     */
    public function __construct(
        public string $estilo,
        public array $integrantes,
        public string $municipio,
        public ?string $grupo,
        public ?string $telefono,
        public ?string $observaciones,
        public int $numeroTarjeta,
        public ?string $categoriaManual,
        public ?string $categoriaObservacion,
    ) {}
}
