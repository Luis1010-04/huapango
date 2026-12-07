<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Inscripcion\Aviso;

/**
 * Avisos de la inscripción como los ve el cliente (esquema Aviso de OpenAPI): {codigo, mensaje}.
 */
final class AvisoResource
{
    /**
     * @param  list<Aviso>  $avisos
     * @return list<array{codigo: string, mensaje: string}>
     */
    public static function lista(array $avisos): array
    {
        return array_map(static fn (Aviso $aviso): array => [
            'codigo' => $aviso->codigo->value,
            'mensaje' => $aviso->mensaje,
        ], $avisos);
    }
}
