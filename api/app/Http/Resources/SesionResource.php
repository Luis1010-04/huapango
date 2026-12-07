<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Actions\Acceso\SesionIniciada;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Respuesta del login: el token (solo se ve aquí) y el usuario con su sesión.
 *
 * @property SesionIniciada $resource
 */
final class SesionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'token' => $this->resource->token,
            'tipo_token' => 'Bearer',
            'usuario' => new UsuarioActualResource($this->resource->usuario),
        ];
    }
}
