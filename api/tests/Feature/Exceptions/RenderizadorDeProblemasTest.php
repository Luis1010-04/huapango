<?php

use App\Exceptions\ProblemaHttp;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
 * Todo error bajo /api sale como application/problem+json con un código estable (docs/API.md §2).
 * El API aún no tiene endpoints que fallen de cada forma: se registran rutas solo para esta prueba.
 */

beforeEach(function () {
    Route::prefix('api/v1/prueba-problemas')->group(function () {
        Route::middleware('auth:sanctum')->get('privada', fn () => response()->noContent());
        Route::get('prohibida', fn () => throw new AuthorizationException('This action is unauthorized.'));
        Route::post('validada', fn (Request $request) => $request->validate(['nombre' => ['required']]));
        Route::middleware('throttle:1,1')->get('limitada', fn () => response()->noContent());
        Route::get('rota', fn () => throw new RuntimeException('SQLSTATE detalle interno'));
        Route::get('con-errores', fn () => throw new ProblemaHttp(422, 'codigo_propio', 'Título propio', 'Detalle propio.', errores: [
            'integrantes.1.edad' => ['Mensaje del campo.'],
        ]));
        Route::get('sin-errores', fn () => throw new ProblemaHttp(409, 'otro_codigo', 'Otro título', 'Otro detalle.'));
    });
});

it('incluye los errores por campo de un problema propio con su código', function () {
    $response = $this->getJson('/api/v1/prueba-problemas/con-errores');

    $response->assertUnprocessable()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertExactJson([
            'type' => 'about:blank',
            'title' => 'Título propio',
            'status' => 422,
            'detail' => 'Detalle propio.',
            'codigo' => 'codigo_propio',
            'errores' => ['integrantes.1.edad' => ['Mensaje del campo.']],
        ]);
});

it('no agrega errores a un problema propio que no nombra campos', function () {
    $response = $this->getJson('/api/v1/prueba-problemas/sin-errores');

    $response->assertConflict()->assertJsonMissingPath('errores');
});

it('responde 401 no_autenticado sin token, aunque la petición no pida JSON', function (array $encabezados) {
    $response = $this->get('/api/v1/prueba-problemas/privada', $encabezados);

    $response->assertUnauthorized()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertExactJson([
            'type' => 'about:blank',
            'title' => 'No autenticado',
            'status' => 401,
            'detail' => 'Inicia sesión para continuar.',
            'codigo' => 'no_autenticado',
        ]);
})->with([
    'con Accept: application/json' => [['Accept' => 'application/json']],
    'sin Accept' => [[]],
]);

it('agrega WWW-Authenticate: Bearer a todo 401', function (Closure $peticion) {
    $response = $peticion();

    $response->assertUnauthorized()->assertHeader('WWW-Authenticate', 'Bearer');
})->with([
    'sin token' => [fn () => test()->getJson('/api/v1/prueba-problemas/privada')],
    'credenciales inválidas en el login' => [fn () => intentarLogin('nadie', PIN_INCORRECTO)],
]);

it('no agrega WWW-Authenticate a los errores que no son 401', function () {
    $response = $this->getJson('/api/v1/prueba-problemas/prohibida');

    $response->assertForbidden()->assertHeaderMissing('WWW-Authenticate');
});

it('responde 403 sin_permiso cuando se niega la autorización', function () {
    $response = $this->getJson('/api/v1/prueba-problemas/prohibida');

    $response->assertForbidden()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJson(['status' => 403, 'codigo' => 'sin_permiso', 'title' => 'Sin permiso']);
});

it('responde 404 no_encontrado en una ruta que no existe', function () {
    $response = $this->getJson('/api/v1/prueba-problemas/no-existe');

    $response->assertNotFound()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJson(['status' => 404, 'codigo' => 'no_encontrado']);
});

it('responde 405 metodo_no_permitido con un método que la ruta no acepta', function () {
    $response = $this->deleteJson('/api/v1/prueba-problemas/prohibida');

    $response->assertMethodNotAllowed()
        ->assertJson(['status' => 405, 'codigo' => 'metodo_no_permitido']);
});

it('responde 422 validacion con los errores por campo', function () {
    $response = $this->postJson('/api/v1/prueba-problemas/validada', []);

    $response->assertUnprocessable()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJson(['status' => 422, 'codigo' => 'validacion'])
        ->assertJsonStructure(['errores' => ['nombre']]);
});

it('responde 429 demasiadas_peticiones y conserva Retry-After', function () {
    $this->getJson('/api/v1/prueba-problemas/limitada')->assertNoContent();

    $response = $this->getJson('/api/v1/prueba-problemas/limitada');

    $response->assertTooManyRequests()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertHeader('Retry-After')
        ->assertJson(['status' => 429, 'codigo' => 'demasiadas_peticiones']);
});

it('responde 500 error_interno sin detalles internos cuando APP_DEBUG está apagado', function () {
    config(['app.debug' => false]);

    $response = $this->getJson('/api/v1/prueba-problemas/rota');

    $response->assertInternalServerError()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertExactJson([
            'type' => 'about:blank',
            'title' => 'Error interno',
            'status' => 500,
            'detail' => 'Ocurrió un error inesperado. Intenta de nuevo.',
            'codigo' => 'error_interno',
        ]);
    expect($response->getContent())->not->toContain('SQLSTATE');
});
