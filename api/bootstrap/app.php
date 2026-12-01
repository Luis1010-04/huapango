<?php

use App\Exceptions\RenderizadorDeProblemas;
use App\Http\Middleware\ExigirPermiso;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        // Solo API: todas las rutas de routes/api.php quedan bajo /api/v1.
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/v1',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // No hay pantalla de inicio de sesión: quien llega sin token recibe 401, nunca una
        // redirección (por defecto Laravel iría a route('login'), que no existe, y daría 500).
        $middleware->redirectGuestsTo(null);

        // Proxies de confianza: solo la red de Docker (config/trustedproxy.php) y solo estos dos
        // encabezados. Así request()->ip() es la IP del dispositivo, nunca la de un contenedor.
        $middleware->trustProxies(headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO);

        // Cada endpoint declara su permiso de la tabla central: ExigirPermiso::para(Modulo, Accion).
        $middleware->alias([ExigirPermiso::ALIAS => ExigirPermiso::class]);

        // Límite estándar de peticiones en todo el API (limitador "api", AppServiceProvider).
        $middleware->throttleApi();
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Todo error del API sale como application/problem+json con un código estable (docs/API.md §2).
        $exceptions->render(fn (Throwable $e, Request $request) => $request->is('api/*')
            ? app(RenderizadorDeProblemas::class)->render($e)
            : null);
    })->create();
