<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Mesa;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Mesa del capturador: categoría que atiende y rango de tarjetas.
 *
 * @mixin Mesa
 */
final class MesaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'categoria' => [
                'clave' => $this->categoria->clave,
                'nombre' => $this->categoria->nombre,
            ],
            'tarjeta_desde' => $this->tarjeta_desde,
            'tarjeta_hasta' => $this->tarjeta_hasta,
        ];
    }
}
