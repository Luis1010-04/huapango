<?php

use Illuminate\Routing\Route as Ruta;
use Illuminate\Support\Facades\Route;

/*
 * Denegar por defecto (AGENTS.md §7): toda ruta de /api/v1 exige token (auth:sanctum) y declara su
 * permiso de la tabla central (ExigirPermiso::para), salvo las de acceso: login es público con límite
 * estricto, y logout y me solo piden un token válido. Una ruta nueva que olvide algo hace fallar esta
 * prueba.
 */

const RUTAS_PUBLICAS = ['api/v1/auth/login'];

const RUTAS_SOLO_CON_TOKEN = ['api/v1/auth/logout', 'api/v1/auth/me'];

/**
 * @return array<string, Ruta>
 */
function rutasDelApi(): array
{
    return collect(Route::getRoutes()->getRoutes())
        ->filter(fn (Ruta $ruta) => str_starts_with($ruta->uri(), 'api/v1/'))
        ->keyBy(fn (Ruta $ruta) => implode('|', $ruta->methods()).' '.$ruta->uri())
        ->all();
}

it('exige token y un permiso de la tabla en cada ruta del API, salvo las de acceso', function () {
    $rutas = rutasDelApi();

    expect($rutas)->not->toBeEmpty();
    foreach ($rutas as $nombre => $ruta) {
        $middleware = $ruta->gatherMiddleware();

        if (in_array($ruta->uri(), RUTAS_PUBLICAS, true)) {
            expect($middleware)->toContain('throttle:login');

            continue;
        }

        expect($middleware)->toContain('auth:sanctum');

        if (! in_array($ruta->uri(), RUTAS_SOLO_CON_TOKEN, true)) {
            expect(collect($middleware)->contains(fn (string $m) => str_starts_with($m, 'permiso:')))
                ->toBeTrue("La ruta {$nombre} no declara su permiso con ExigirPermiso::para(Modulo, Accion).");
        }
    }
});

it('aplica el límite estándar de peticiones a todo el grupo api', function () {
    expect(Route::getMiddlewareGroups()['api'])->toContain('throttle:api');
});
