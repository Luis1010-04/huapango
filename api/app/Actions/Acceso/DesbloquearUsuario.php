<?php

declare(strict_types=1);

namespace App\Actions\Acceso;

use App\Actions\Bitacora\RegistrarEnBitacora;
use App\Enums\EventoAcceso;
use App\Enums\OrigenEvento;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Quita el bloqueo por intentos fallidos: intentos_fallidos a 0 y bloqueado_hasta a nulo, con el
 * valor anterior y el nuevo en la bitácora. Hoy lo usa el comando usuarios:desbloquear; el
 * endpoint para ADT/ENC es una tarea posterior.
 */
final class DesbloquearUsuario
{
    public function __construct(
        private readonly RegistrarEnBitacora $bitacora,
    ) {}

    /**
     * @param  User  $quien  quien autoriza el desbloqueo (queda como user_id en la bitácora)
     * @param  OrigenEvento  $origen  consola (comando) o api (el endpoint, cuando exista)
     * @return bool false si el usuario no tenía intentos fallidos ni bloqueo (no cambia nada).
     */
    public function handle(User $usuario, User $quien, string $motivo, string $dispositivo, OrigenEvento $origen, ?string $ip = null): bool
    {
        return DB::transaction(function () use ($usuario, $motivo, $dispositivo, $origen, $quien, $ip): bool {
            $usuario = User::query()->whereKey($usuario->id)->lockForUpdate()->firstOrFail();

            if ($usuario->intentos_fallidos === 0 && $usuario->bloqueado_hasta === null) {
                return false;
            }

            $antes = [
                'intentos_fallidos' => $usuario->intentos_fallidos,
                'bloqueado_hasta' => $usuario->bloqueado_hasta?->toIso8601ZuluString(),
            ];

            $usuario->intentos_fallidos = 0;
            $usuario->bloqueado_hasta = null;
            $usuario->save();

            $this->bitacora->handle(
                accion: EventoAcceso::Desbloqueo->value,
                entidad: 'users',
                entidadId: $usuario->id,
                usuario: $quien,
                antes: $antes,
                despues: ['intentos_fallidos' => 0, 'bloqueado_hasta' => null],
                motivo: $motivo,
                ip: $ip,
                dispositivo: $dispositivo,
                origen: $origen,
            );

            return true;
        });
    }
}
