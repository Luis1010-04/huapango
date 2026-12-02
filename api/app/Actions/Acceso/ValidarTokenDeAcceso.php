<?php

declare(strict_types=1);

namespace App\Actions\Acceso;

use App\Enums\EstadoUsuario;
use App\Enums\Rol;
use App\Models\User;
use Carbon\CarbonImmutable;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Única regla que decide si un token de Sanctum sigue sirviendo. Sanctum la llama en cada petición
 * (Sanctum::authenticateAccessTokensUsing, en AppServiceProvider) después de aplicar la caducidad
 * global de 12 horas (SANCTUM_TOKEN_EXPIRATION). Un token que no sirve recibe 401: el de un usuario
 * inactivo, el que trae habilidades que su rol no tiene y el caducado.
 */
final class ValidarTokenDeAcceso
{
    /**
     * @param  bool  $vigenteSegunSanctum  false si ya pasó la caducidad global.
     */
    public function handle(PersonalAccessToken $token, bool $vigenteSegunSanctum): bool
    {
        $usuario = $token->tokenable;

        // Un usuario inactivo no entra, aunque su token no haya caducado.
        if (! $usuario instanceof User || $usuario->estado !== EstadoUsuario::Activo) {
            return false;
        }

        // Un token con alguna habilidad que su rol no tiene no sirve: el comodín "*", un token emitido
        // a mano o uno de antes de que el rol perdiera una habilidad. Así un token nunca concede más
        // que su rol, aunque la tabla de permisos también lo niegue más adelante.
        if (array_diff($token->abilities ?? [], $usuario->role->habilidades()) !== []) {
            return false;
        }

        return $this->vigentePorRol($usuario->role, $token, $vigenteSegunSanctum);
    }

    /**
     * Cuándo deja de servir el token. Si se agrega una caducidad por rol, se refleja aquí también.
     */
    public function expiraEn(PersonalAccessToken $token): CarbonImmutable
    {
        return CarbonImmutable::parse($token->created_at)->addMinutes((int) config('sanctum.expiration'));
    }

    /**
     * Punto de extensión para una caducidad por rol (docs/adr/0001, .ai/guidelines/api-seguridad.md):
     * hoy todos los roles usan la global. Para un rol con otra caducidad, agrega su caso calculándola
     * desde $token->created_at (y ajusta expiraEn()); los demás roles siguen con la global. Ejemplo:
     *
     *     Rol::Jurado => $token->created_at?->greaterThan(now()->subHours(8)) ?? false,
     */
    private function vigentePorRol(Rol $rol, PersonalAccessToken $token, bool $vigenteSegunSanctum): bool
    {
        return match ($rol) {
            default => $vigenteSegunSanctum,
        };
    }
}
