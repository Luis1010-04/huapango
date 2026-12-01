<?php

declare(strict_types=1);

namespace App\Actions\Bitacora;

use App\Models\Bitacora;
use App\Models\User;

/**
 * Escribe un registro en la bitácora (solo inserción: la base rechaza UPDATE, DELETE y TRUNCATE).
 *
 * Nunca recibe PIN, tokens ni datos personales completos. $usuario es quien hace la acción (nulo si
 * nadie se ha autenticado, como en un login fallido); $entidad y $entidadId, sobre qué la hace.
 */
final class RegistrarEnBitacora
{
    /**
     * @param  array<string, mixed>|null  $antes
     * @param  array<string, mixed>|null  $despues
     */
    public function handle(
        string $accion,
        string $entidad,
        ?int $entidadId = null,
        ?User $usuario = null,
        ?array $antes = null,
        ?array $despues = null,
        ?string $motivo = null,
        ?string $ip = null,
        ?string $dispositivo = null,
        ?int $concursoId = null,
    ): Bitacora {
        $registro = new Bitacora;
        $registro->concurso_id = $concursoId;
        $registro->user_id = $usuario?->id;
        $registro->accion = $accion;
        $registro->entidad = $entidad;
        $registro->entidad_id = $entidadId;
        $registro->antes = $antes;
        $registro->despues = $despues;
        $registro->motivo = $motivo;
        $registro->ip = $ip;
        $registro->dispositivo = $dispositivo;
        $registro->save();

        return $registro;
    }
}
