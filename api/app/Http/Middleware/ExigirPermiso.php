<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Acceso\MatrizPermisos;
use App\Domain\Acceso\Permiso;
use App\Enums\Accion;
use App\Enums\Modulo;
use App\Models\User;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Laravel\Sanctum\Contracts\HasAbilities;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

/**
 * Exige un permiso de la tabla central (MatrizPermisos) en una ruta. Va después de auth:sanctum:
 *
 *     Route::post('/parejas', ...)->middleware(['auth:sanctum', ExigirPermiso::para(Modulo::Inscripciones, Accion::Crear)]);
 *
 * Niega por defecto: 401 sin usuario autenticado; 403 si el rol no tiene el permiso en la tabla, si el
 * permiso no tiene habilidad de token en este ciclo o si el token no trae esa habilidad (el comodín
 * "*" no cuenta). Una clave de
 * permiso que no existe es un error de programación: lanza una excepción (500), nunca deja pasar.
 */
final class ExigirPermiso
{
    public const ALIAS = 'permiso';

    /**
     * Middleware para declarar el permiso de una ruta: "permiso:inscripciones.crear".
     */
    public static function para(Modulo $modulo, Accion $accion): string
    {
        return self::ALIAS.':'.Permiso::de($modulo, $accion)->clave();
    }

    /**
     * @param  Closure(Request): Response  $next
     *
     * @throws AuthenticationException
     * @throws AuthorizationException
     */
    public function handle(Request $request, Closure $next, string $clave): Response
    {
        $permiso = Permiso::desdeClave($clave);
        $usuario = $request->user();

        if (! $usuario instanceof User) {
            throw new AuthenticationException;
        }

        Gate::forUser($usuario)->authorize($permiso->clave());

        if (! $this->tokenTraeHabilidad($usuario, MatrizPermisos::habilidadDeToken($permiso))) {
            throw new AuthorizationException;
        }

        return $next($request);
    }

    /**
     * Compara la habilidad de forma literal: tokenCan() de Sanctum aceptaría también el comodín "*",
     * que createToken() pone cuando no se indican habilidades. Aquí "*" no concede nada.
     */
    private function tokenTraeHabilidad(User $usuario, ?string $habilidad): bool
    {
        /** @var HasAbilities|null $token Nulo si el usuario no se autenticó con un token. */
        $token = $usuario->currentAccessToken();

        return $habilidad !== null
            && $token instanceof PersonalAccessToken
            && in_array($habilidad, $token->abilities ?? [], true);
    }
}
