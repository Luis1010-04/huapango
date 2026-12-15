<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Integrante;
use App\Models\Pareja;
use Illuminate\Http\Request;

/**
 * Una pareja en GET /parejas/{folio} (esquema ParejaDetallada de OpenAPI): lo del listado más el cálculo
 * de la categoría, las observaciones y, por integrante, su categoría, documentos y firma de tutor.
 *
 * Además de las relaciones del listado, espera cargadas categoriaCalculada e integrantes.categoriaEdad.
 *
 * @mixin Pareja
 */
final class ParejaDetalladaResource extends ParejaListadaResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $completo = $this->perfil->esCompleto();

        return [
            ...parent::toArray($request),
            'categoria_calculada' => ClaveYNombre::de($this->categoriaCalculada),
            'categoria_origen' => $this->categoria_origen->value,
            'categoria_observacion' => $this->when($completo, fn (): ?string => $this->categoria_observacion),
            'promedio_edad' => $this->promedio_edad === null ? null : (float) $this->promedio_edad,
            'diferencia_edad' => $this->diferencia_edad,
            'observaciones' => $this->when($completo, fn (): ?string => $this->observaciones),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function integrante(Integrante $integrante): array
    {
        $completo = $this->perfil->esCompleto();

        return [
            ...parent::integrante($integrante),
            'categoria' => ClaveYNombre::de($integrante->categoriaEdad),
            'documentos' => $this->when($completo, fn (): array => [
                'acta' => $integrante->doc_acta,
                'curp' => $integrante->doc_curp,
                'ine' => $integrante->doc_ine,
                'foto' => $integrante->doc_foto,
            ]),
            'firma_tutor' => $this->when($completo, fn (): bool => $integrante->firma_tutor),
        ];
    }
}
