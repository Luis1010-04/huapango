<?php

declare(strict_types=1);

namespace App\Actions\Inscripcion;

use App\Enums\EstadoInscripcion;
use App\Enums\EstadoPareja;
use App\Enums\OrdenDeParejas;
use App\Enums\OrigenCategoria;

/**
 * Lo que pide el listado de parejas, ya validado (ListarParejasRequest). Nulo es "sin ese filtro".
 */
final readonly class FiltrosDeParejas
{
    public function __construct(
        public int $pagina,
        public int $porPagina,
        public OrdenDeParejas $orden,
        public bool $descendente,
        public ?string $busqueda = null,
        public ?string $estilo = null,
        public ?string $categoria = null,
        public ?int $mesaId = null,
        public ?EstadoPareja $estado = null,
        public ?EstadoInscripcion $estadoInscripcion = null,
        public ?OrigenCategoria $categoriaOrigen = null,
    ) {}
}
