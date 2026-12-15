<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Categoria;
use App\Models\Estilo;

/**
 * Un valor del catálogo como lo ve el cliente: {clave, nombre}.
 */
final class ClaveYNombre
{
    /**
     * @return array{clave: string, nombre: string}|null
     */
    public static function de(Categoria|Estilo|null $valor): ?array
    {
        return $valor === null ? null : ['clave' => $valor->clave, 'nombre' => $valor->nombre];
    }
}
