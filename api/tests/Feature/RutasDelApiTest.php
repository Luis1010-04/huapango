<?php

use Illuminate\Routing\Route as Ruta;
use Illuminate\Support\Facades\Route;

/*
 * Denegar por defecto (AGENTS.md §7): toda ruta de /api/v1 exige token (auth:sanctum) y declara su
 * permiso de la tabla central (ExigirPermiso::para), salvo las de acceso: login es público con límite
 * estricto, y logout y me solo piden un token válido. Ninguna ruta del API excluye middleware
 * (withoutMiddleware): gatherMiddleware() lo seguiría mostrando aunque no corra.
 *
 * Fuera de /api/v1 solo existen las rutas de la lista blanca, por método y URI. Cualquier otra
 * (por ejemplo, storage/{path} de un disco con 'serve' => true) hace fallar esta prueba.
 */

const RUTAS_PUBLICAS = ['api/v1/auth/login'];

const RUTAS_SOLO_CON_TOKEN = ['api/v1/auth/logout', 'api/v1/auth/me'];

/**
 * Rutas que no son del API, "MÉTODOS URI". Swagger y Boost solo existen en el perfil dev.
 */
const RUTAS_FUERA_DEL_API = [
    'GET|HEAD up',                          // Estado del servicio (healthcheck de Docker)
    'GET|HEAD api/documentation',           // Swagger UI (solo dev)
    'GET|HEAD api/oauth2-callback',         // Swagger UI (solo dev)
    'GET|HEAD docs',                        // JSON de OpenAPI (solo dev)
    'GET|HEAD docs/asset/{asset}',          // Recursos de Swagger UI (solo dev)
    'POST _boost/browser-logs',             // Laravel Boost (solo dev)
];

/**
 * Todas las rutas registradas, por "MÉTODOS URI".
 *
 * @return array<string, Ruta>
 */
function todasLasRutas(): array
{
    return collect(Route::getRoutes()->getRoutes())
        ->keyBy(fn (Ruta $ruta) => implode('|', $ruta->methods()).' '.$ruta->uri())
        ->all();
}

/**
 * @return array<string, Ruta>
 */
function rutasDelApi(): array
{
    return array_filter(todasLasRutas(), fn (Ruta $ruta) => str_starts_with($ruta->uri(), 'api/v1/'));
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

it('no excluye ningún middleware en las rutas del API', function () {
    $conExclusiones = collect(rutasDelApi())
        ->filter(fn (Ruta $ruta) => $ruta->excludedMiddleware() !== [])
        ->map(fn (Ruta $ruta) => $ruta->excludedMiddleware())
        ->all();

    expect($conExclusiones)->toBe([]);
});

it('no registra rutas fuera del API salvo las de la lista blanca', function () {
    $fueraDelApi = array_keys(array_diff_key(todasLasRutas(), rutasDelApi()));

    expect(array_values(array_diff($fueraDelApi, RUTAS_FUERA_DEL_API)))->toBe([]);
});

it('aplica el límite estándar de peticiones a todo el grupo api', function () {
    expect(Route::getMiddlewareGroups()['api'])->toContain('throttle:api');
});
