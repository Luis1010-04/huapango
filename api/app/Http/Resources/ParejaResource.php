<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Integrante;
use App\Models\Pareja;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Una pareja inscrita (esquema Pareja de OpenAPI). Se identifica por su folio; el id y el uuid son
 * internos. Espera cargadas las relaciones estilo, categoria, categoriaCalculada, tarjeta, mesa e
 * integrantes.categoriaEdad.
 *
 * @mixin Pareja
 */
final class ParejaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'folio' => $this->folio,
            'estado_inscripcion' => $this->estado_inscripcion->value,
            'estilo' => ClaveYNombre::de($this->estilo),
            'categoria' => ClaveYNombre::de($this->categoria),
            'categoria_calculada' => ClaveYNombre::de($this->categoriaCalculada),
            'categoria_origen' => $this->categoria_origen->value,
            'categoria_observacion' => $this->categoria_observacion,
            'promedio_edad' => (float) $this->promedio_edad,
            'diferencia_edad' => $this->diferencia_edad,
            'numero_tarjeta' => $this->tarjeta?->numero,
            'mesa' => $this->mesa?->nombre,
            'municipio' => $this->municipio,
            'grupo' => $this->grupo,
            'telefono' => $this->telefono,
            'observaciones' => $this->observaciones,
            'integrantes' => $this->integrantes->sortBy('posicion')->values()->map(static fn (Integrante $integrante): array => [
                'posicion' => $integrante->posicion,
                'nombres' => $integrante->nombres,
                'apellido_paterno' => $integrante->apellido_paterno,
                'apellido_materno' => $integrante->apellido_materno,
                'edad' => $integrante->edad,
                'categoria' => ClaveYNombre::de($integrante->categoriaEdad),
                'documentos' => [
                    'acta' => $integrante->doc_acta,
                    'curp' => $integrante->doc_curp,
                    'ine' => $integrante->doc_ine,
                    'foto' => $integrante->doc_foto,
                ],
                'firma_tutor' => $integrante->firma_tutor,
            ])->all(),
            'registrada_at' => $this->created_at?->toIso8601ZuluString(),
        ];
    }
}
