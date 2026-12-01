<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Actions\Acceso\ValidarTokenDeAcceso;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Laravel\Sanctum\Contracts\HasAbilities;
use Laravel\Sanctum\PersonalAccessToken;
use LogicException;

/**
 * Usuario autenticado y su sesión en este dispositivo (GET /auth/me y el login). Las habilidades son
 * las del token actual, que son las que valen en cada petición. Nunca incluye el PIN ni el token.
 *
 * @mixin User
 */
final class UsuarioActualResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var HasAbilities|null $token Nulo si el usuario no se autenticó con un token. */
        $token = $this->currentAccessToken();

        if (! $token instanceof PersonalAccessToken) {
            throw new LogicException('UsuarioActualResource requiere un usuario autenticado con token.');
        }

        return [
            'id' => $this->id,
            'username' => $this->username,
            'nombre' => $this->nombre,
            'rol' => $this->role->value,
            'mesa' => $this->mesa_id === null ? null : new MesaResource($this->mesa),
            'habilidades' => $token->abilities ?? [],
            'dispositivo' => $token->name,
            'expira_at' => app(ValidarTokenDeAcceso::class)->expiraEn($token)->toIso8601ZuluString(),
        ];
    }
}
