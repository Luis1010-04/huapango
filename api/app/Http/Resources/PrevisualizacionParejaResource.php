<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Inscripcion\Aviso;
use App\Domain\Inscripcion\CategoriaPorEdad;
use App\Domain\Inscripcion\ResultadoCategoria;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Respuesta de POST /parejas/previsualizacion (esquema PrevisualizacionPareja de OpenAPI).
 *
 * @property ResultadoCategoria $resource
 */
final class PrevisualizacionParejaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $resultado = $this->resource;

        return [
            'categoria_sugerida' => self::categoria($resultado->categoria),
            'promedio_edad' => $resultado->promedio,
            'diferencia_edad' => $resultado->diferencia,
            'categoria_mesa' => self::categoria($resultado->categoriaMesa),
            'coincide_con_mesa' => $resultado->coincideConMesa(),
            'integrantes' => array_map(static fn (int $integrante): array => [
                'edad' => $resultado->edades[$integrante],
                'categoria' => self::categoria($resultado->categoriasDeIntegrantes[$integrante]),
                'fuera_de_categoria' => $resultado->fueraDeCategoria($integrante),
            ], [0, 1]),
            'avisos' => array_map(static fn (Aviso $aviso): array => [
                'codigo' => $aviso->codigo->value,
                'mensaje' => $aviso->mensaje,
            ], $resultado->avisos),
        ];
    }

    /**
     * @return array{clave: string, nombre: string}|null
     */
    private static function categoria(?CategoriaPorEdad $categoria): ?array
    {
        return $categoria === null ? null : ['clave' => $categoria->clave, 'nombre' => $categoria->nombre];
    }
}
