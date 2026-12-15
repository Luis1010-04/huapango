<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Actions\Inscripcion\PaginaDeParejas;
use App\Enums\PerfilDePareja;
use App\Models\Pareja;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * GET /parejas (esquema PaginaDeParejas de OpenAPI): data con las parejas de la página y meta con los
 * totales, para una tabla con paginación en el servidor.
 *
 * @property PaginaDeParejas $resource
 */
final class PaginaDeParejasResource extends JsonResource
{
    public function __construct(PaginaDeParejas $pagina, private readonly PerfilDePareja $perfil)
    {
        parent::__construct($pagina);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'data' => $this->resource->parejas
                ->map(fn (Pareja $pareja): array => (new ParejaListadaResource($pareja, $this->perfil))->resolve($request))
                ->all(),
            'meta' => [
                'total' => $this->resource->total,
                'total_filtrado' => $this->resource->totalFiltrado,
                'pagina' => $this->resource->pagina,
                'por_pagina' => $this->resource->porPagina,
                'paginas' => $this->resource->paginas,
            ],
        ];
    }
}
