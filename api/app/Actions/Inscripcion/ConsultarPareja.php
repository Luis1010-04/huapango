<?php

declare(strict_types=1);

namespace App\Actions\Inscripcion;

use App\Models\Pareja;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Gate;

/**
 * Una pareja por su folio, con todo lo que muestra el detalle (GET /parejas/{folio}, docs/API.md §4.3).
 * La autorización (ParejaPolicy::view) va antes de cargar las relaciones.
 */
final class ConsultarPareja
{
    /**
     * @throws ModelNotFoundException si el folio no existe (404)
     * @throws AuthorizationException si la pareja está fuera del alcance del usuario (también 404)
     */
    public function handle(User $usuario, string $folio): Pareja
    {
        $pareja = Pareja::query()->where('folio', $folio)->firstOrFail();

        Gate::forUser($usuario)->authorize('view', $pareja);

        return $pareja->load([
            'estilo', 'categoria', 'categoriaCalculada', 'tarjeta', 'mesa', 'integrantes.categoriaEdad',
            ...($usuario->role->perfilDePareja()->esCompleto() ? ['registradaPor:id,nombre'] : []),
        ]);
    }
}
