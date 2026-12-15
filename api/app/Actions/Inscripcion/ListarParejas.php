<?php

declare(strict_types=1);

namespace App\Actions\Inscripcion;

use App\Models\Pareja;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Gate;

/**
 * Una página de las parejas que el usuario puede ver (GET /parejas, docs/API.md §4.4). El alcance del
 * usuario (Pareja::visiblePara) se aplica antes que la búsqueda y los filtros: nada de lo que pida la
 * petición lo amplía.
 */
final class ListarParejas
{
    /**
     * @throws AuthorizationException si el rol no consulta parejas
     */
    public function handle(User $usuario, FiltrosDeParejas $filtros): PaginaDeParejas
    {
        Gate::forUser($usuario)->authorize('viewAny', Pareja::class);

        $filtradas = $this->filtrar(Pareja::query()->visiblePara($usuario), $filtros);
        $totalFiltrado = $filtradas->count();
        $paginas = (int) ceil($totalFiltrado / $filtros->porPagina);

        return new PaginaDeParejas(
            // Después de la última página no hay nada que leer.
            parejas: $filtros->pagina > $paginas ? new Collection : $this->ordenar($filtradas, $filtros)
                ->with([
                    'estilo', 'categoria', 'tarjeta', 'mesa', 'integrantes',
                    ...($usuario->role->perfilDePareja()->esCompleto() ? ['registradaPor:id,nombre'] : []),
                ])
                ->forPage($filtros->pagina, $filtros->porPagina)
                ->get(),
            total: Pareja::query()->visiblePara($usuario)->count(),
            totalFiltrado: $totalFiltrado,
            pagina: $filtros->pagina,
            porPagina: $filtros->porPagina,
            paginas: $paginas,
        );
    }

    /**
     * @param  Builder<Pareja>  $consulta
     * @return Builder<Pareja>
     */
    private function filtrar(Builder $consulta, FiltrosDeParejas $filtros): Builder
    {
        if ($filtros->busqueda !== null) {
            $consulta->buscar($filtros->busqueda);
        }

        if ($filtros->estilo !== null) {
            $consulta->whereRelation('estilo', 'clave', $filtros->estilo);
        }

        if ($filtros->categoria !== null) {
            $consulta->whereRelation('categoria', 'clave', $filtros->categoria);
        }

        $igualdades = array_filter([
            'parejas.mesa_id' => $filtros->mesaId,
            'parejas.estado' => $filtros->estado,
            'parejas.estado_inscripcion' => $filtros->estadoInscripcion,
            'parejas.categoria_origen' => $filtros->categoriaOrigen,
        ], static fn (mixed $valor): bool => $valor !== null);

        foreach ($igualdades as $columna => $valor) {
            $consulta->where($columna, $valor);
        }

        return $consulta;
    }

    /**
     * Por la columna pedida; si empatan, por folio en la misma dirección, para que las páginas no repitan
     * ni salten parejas. Las que no tienen el dato van al final en las dos direcciones.
     *
     * @param  Builder<Pareja>  $consulta
     * @return Builder<Pareja>
     */
    private function ordenar(Builder $consulta, FiltrosDeParejas $filtros): Builder
    {
        $direccion = $filtros->descendente ? 'desc' : 'asc';

        return $consulta
            ->orderByRaw("{$filtros->orden->sql()} {$direccion} nulls last")
            ->orderByRaw("parejas.folio {$direccion} nulls last")
            ->orderBy('parejas.id', $direccion);
    }
}
