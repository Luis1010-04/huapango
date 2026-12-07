<?php

declare(strict_types=1);

namespace App\Actions\Inscripcion;

/**
 * Un integrante del alta, ya validado (RegistrarParejaRequest). Las marcas de documentos son de
 * "recibido": no se guardan copias (RN-07).
 */
final readonly class DatosIntegrante
{
    public function __construct(
        public string $nombres,
        public string $apellidoPaterno,
        public ?string $apellidoMaterno,
        public int $edad,
        public bool $docActa,
        public bool $docCurp,
        public bool $docIne,
        public bool $docFoto,
        public bool $docHojaPreregistro,
        public bool $firmaTutor,
    ) {}
}
