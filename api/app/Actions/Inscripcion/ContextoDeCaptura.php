<?php

declare(strict_types=1);

namespace App\Actions\Inscripcion;

use App\Models\Categoria;
use App\Models\Concurso;
use App\Models\Mesa;
use Illuminate\Support\Collection;

/**
 * Lo que la captura necesita de la mesa del capturador: la mesa (con su categoría), su concurso y las
 * categorías activas del concurso. Lo carga PrevisualizarPareja::contexto() una sola vez por alta o
 * previsualización.
 */
final readonly class ContextoDeCaptura
{
    /**
     * @param  Collection<string, Categoria>  $categorias  las activas del concurso, por clave y en su orden
     */
    public function __construct(
        public Mesa $mesa,
        public Concurso $concurso,
        public Collection $categorias,
    ) {}
}
