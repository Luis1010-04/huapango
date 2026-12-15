<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Acceso\MatrizPermisos;
use App\Domain\Acceso\Permiso;
use App\Enums\Accion;
use App\Enums\Modulo;
use App\Models\Pareja;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Reglas finas de la consulta de parejas (docs/SRS.md §7, docs/API.md §4.2 y §6), además del permiso que
 * declara la ruta. Qué parejas ve cada rol lo dice el modelo: Pareja::visiblePara() en el listado y
 * Pareja::esVisiblePara() en el detalle.
 */
final class ParejaPolicy
{
    public function viewAny(User $usuario): bool
    {
        return MatrizPermisos::permite($usuario->role, Permiso::de(Modulo::Inscripciones, Accion::Ver));
    }

    /**
     * Una pareja fuera del alcance del usuario (de otra mesa, o dada de baja si su rol no las ve) responde
     * 404, igual que un folio que no existe: un 403 diría que la pareja existe.
     */
    public function view(User $usuario, Pareja $pareja): Response
    {
        if (! $this->viewAny($usuario)) {
            return Response::deny();
        }

        return $pareja->esVisiblePara($usuario) ? Response::allow() : Response::denyAsNotFound();
    }
}
