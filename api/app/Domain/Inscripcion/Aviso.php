<?php

declare(strict_types=1);

namespace App\Domain\Inscripcion;

use App\Enums\AvisoInscripcion;

/**
 * Un aviso de la inscripción, con su código estable y el mensaje para el capturador.
 */
final readonly class Aviso
{
    public function __construct(
        public AvisoInscripcion $codigo,
        public string $mensaje,
    ) {}
}
