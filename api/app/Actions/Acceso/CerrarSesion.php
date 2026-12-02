<?php

declare(strict_types=1);

namespace App\Actions\Acceso;

use App\Actions\Bitacora\RegistrarEnBitacora;
use App\Enums\EventoAcceso;
use App\Enums\OrigenEvento;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Cierra la sesión del dispositivo actual: revoca solo el token con el que llegó la petición. Los
 * tokens de los otros dispositivos del usuario siguen sirviendo.
 */
final class CerrarSesion
{
    public function __construct(
        private readonly RegistrarEnBitacora $bitacora,
    ) {}

    public function handle(User $usuario, PersonalAccessToken $token, ?string $ip): void
    {
        DB::transaction(function () use ($usuario, $token, $ip): void {
            $token->delete();

            $this->bitacora->handle(
                accion: EventoAcceso::Logout->value,
                entidad: 'users',
                entidadId: $usuario->id,
                usuario: $usuario,
                ip: $ip,
                dispositivo: $token->name,
                origen: OrigenEvento::Api,
            );
        });
    }
}
