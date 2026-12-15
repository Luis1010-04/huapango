<?php

declare(strict_types=1);

namespace App\Actions\Inscripcion;

use App\Models\Pareja;
use Illuminate\Database\Eloquent\Collection;

/**
 * Una página del listado de parejas y sus totales.
 */
final readonly class PaginaDeParejas
{
    /**
     * @param  Collection<int, Pareja>  $parejas
     * @param  int  $total  Las que ve el usuario, sin filtros.
     * @param  int  $totalFiltrado  Las que ve el usuario y cumplen la búsqueda y los filtros.
     */
    public function __construct(
        public Collection $parejas,
        public int $total,
        public int $totalFiltrado,
        public int $pagina,
        public int $porPagina,
        public int $paginas,
    ) {}
}
