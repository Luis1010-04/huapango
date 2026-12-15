<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Enums\PerfilDePareja;
use App\Models\Integrante;
use App\Models\Pareja;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Una pareja en GET /parejas (esquema ParejaListada de OpenAPI). Con el perfil reducido, los campos que
 * no le tocan no aparecen: ni en null. El id y el uuid nunca salen.
 *
 * Espera cargadas las relaciones estilo, categoria, tarjeta, mesa e integrantes y, con el perfil
 * completo, registradaPor.
 *
 * @mixin Pareja
 */
class ParejaListadaResource extends JsonResource
{
    final public function __construct(Pareja $pareja, protected readonly PerfilDePareja $perfil)
    {
        parent::__construct($pareja);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $completo = $this->perfil->esCompleto();

        return [
            'folio' => $this->folio,
            'estado' => $this->estado->value,
            'estado_inscripcion' => $this->estado_inscripcion->value,
            'estilo' => ClaveYNombre::de($this->estilo),
            'categoria' => ClaveYNombre::de($this->categoria),
            'numero_tarjeta' => $this->tarjeta?->numero,
            'mesa' => $this->mesa?->nombre,
            'municipio' => $this->municipio,
            'grupo' => $this->grupo,
            'telefono' => $this->when($completo, fn (): ?string => $this->telefono),
            'integrantes' => $this->integrantes->map(fn (Integrante $integrante): array => $this->integrante($integrante))->all(),
            'registrada_at' => $this->created_at?->toIso8601ZuluString(),
            'registrada_por' => $this->when($completo, fn (): ?string => $this->registradaPor?->nombre),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function integrante(Integrante $integrante): array
    {
        return [
            'posicion' => $integrante->posicion,
            'nombres' => $integrante->nombres,
            'apellido_paterno' => $integrante->apellido_paterno,
            'apellido_materno' => $integrante->apellido_materno,
            'nombre_completo' => $integrante->nombreCompleto(),
            'edad' => $integrante->edad,
        ];
    }
}
