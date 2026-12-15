<?php

namespace App\Providers;

use App\Actions\Acceso\ValidarTokenDeAcceso;
use App\Domain\Acceso\MatrizPermisos;
use App\Domain\Acceso\Permiso;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Fuera de producción, leer una relación sin cargar lanza una excepción: las consultas N+1 fallan en
        // las pruebas. En producción solo harían más lenta la respuesta.
        Model::preventLazyLoading(! $this->app->isProduction());

        $this->definirPermisos();
        $this->definirLimitesDePeticiones();

        // Una sola regla decide si un token sigue sirviendo: usuario activo y caducidad (global o por rol).
        Sanctum::authenticateAccessTokensUsing(
            static fn (PersonalAccessToken $token, bool $vigente): bool => app(ValidarTokenDeAcceso::class)->handle($token, $vigente),
        );
    }

    /**
     * Un Gate por permiso (inscripciones.crear, ...) leído de la tabla central. Sin Gate::before:
     * ningún rol, ni el administrador técnico, tiene permisos fuera de la tabla.
     */
    private function definirPermisos(): void
    {
        foreach (Permiso::todos() as $permiso) {
            Gate::define(
                $permiso->clave(),
                static fn (User $usuario): bool => MatrizPermisos::permite($usuario->role, $permiso),
            );
        }
    }

    /**
     * Límites de peticiones (docs/API.md §1). La IP es la del dispositivo (config/trustedproxy.php).
     */
    private function definirLimitesDePeticiones(): void
    {
        // Estricto en el login: por IP y usuario, y un tope más alto por IP. El bloqueo por usuario va
        // aparte (IniciarSesion). El usuario se normaliza como en LoginRequest; si no es texto, cuenta
        // como vacío (la validación lo rechaza después con 422).
        RateLimiter::for('login', static function (Request $request): array {
            $username = $request->input('username');
            $username = is_string($username) ? Str::lower(trim($username)) : '';

            return [
                Limit::perMinute((int) config('acceso.login_por_minuto'))->by('login|'.$request->ip().'|'.$username),
                Limit::perMinute((int) config('acceso.login_por_minuto_ip'))->by('login-ip|'.$request->ip()),
            ];
        });

        // Estándar en el resto, por usuario autenticado; sin token, por IP.
        RateLimiter::for('api', static function (Request $request): Limit {
            $usuario = $request->user('sanctum');

            return Limit::perMinute((int) config('acceso.api_por_minuto'))
                ->by($usuario instanceof User ? "usuario|{$usuario->id}" : 'ip|'.$request->ip());
        });
    }
}
