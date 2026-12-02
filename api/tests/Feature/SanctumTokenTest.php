<?php

use App\Enums\Rol;
use App\Models\User;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    // El API aún no tiene endpoints: una ruta protegida solo para esta prueba.
    Route::middleware('auth:sanctum')->get('/api/v1/prueba-token', fn () => response()->noContent());
});

it('acepta un token a las 11 h 59 min de emitido', function () {
    $this->travelTo('2027-02-05 10:00:00');
    $token = tokenDe(User::factory()->create());
    $this->travelTo('2027-02-05 21:59:00');

    $response = $this->withToken($token)->getJson('/api/v1/prueba-token');

    $response->assertNoContent();
});

it('rechaza con 401 un token a las 12 h 01 min de emitido', function () {
    $this->travelTo('2027-02-05 10:00:00');
    $token = tokenDe(User::factory()->create());
    $this->travelTo('2027-02-05 22:01:00');

    $response = $this->withToken($token)->getJson('/api/v1/prueba-token');

    $response->assertUnauthorized();
});

it('caduca el token justo a las 12 horas: sirve un segundo antes y no un segundo después', function (string $ahora, int $estado) {
    $this->travelTo('2027-02-05 10:00:00');
    $token = tokenDe(User::factory()->create());
    $this->travelTo($ahora);

    $response = $this->withToken($token)->getJson('/api/v1/prueba-token');

    $response->assertStatus($estado);
})->with([
    '11 h 59 min 59 s' => ['2027-02-05 21:59:59', 204],
    '12 h 00 min 01 s' => ['2027-02-05 22:00:01', 401],
]);

/*
 * Habilidades del token por Bearer (ValidarTokenDeAcceso): un token con alguna habilidad que su rol no
 * tiene recibe 401 aquí, antes de llegar a la tabla de permisos. NO las juntes con las pruebas de la
 * capa del Gate en tests/Feature/Http/Middleware/ExigirPermisoTest.php, que autentican sin pasar por
 * esta validación (autenticadoConHabilidades) para probar que la tabla niega por sí sola. Las dos
 * capas se prueban por separado a propósito: si una se rompe, la otra sigue negando.
 */

it('rechaza con 401 un token con las habilidades de otro rol', function () {
    $token = tokenDe(usuarioConRol(Rol::Jurado), habilidades: Rol::Capturador->habilidades());

    $response = $this->withToken($token)->getJson('/api/v1/prueba-token');

    $response->assertUnauthorized()->assertJson(['codigo' => 'no_autenticado']);
});

it('rechaza con 401 un token comodín «*» aunque el rol sí tenga habilidades', function () {
    $token = tokenDe(usuarioConRol(Rol::Capturador), habilidades: ['*']);

    $response = $this->withToken($token)->getJson('/api/v1/prueba-token');

    $response->assertUnauthorized();
});

it('acepta un token con solo parte de las habilidades de su rol', function () {
    $token = tokenDe(usuarioConRol(Rol::Capturador), habilidades: ['registro:leer']);

    $response = $this->withToken($token)->getJson('/api/v1/prueba-token');

    $response->assertNoContent();
});

it('usa 720 minutos si SANCTUM_TOKEN_EXPIRATION no está definida, está vacía o vale 0', function (?string $valor) {
    $config = conVariableDeEntorno('SANCTUM_TOKEN_EXPIRATION', $valor, fn () => require config_path('sanctum.php'));

    expect($config['expiration'])->toBe(720);
})->with([
    'sin definir' => [null],
    'vacía' => [''],
    'cero' => ['0'],
]);

it('toma la caducidad de SANCTUM_TOKEN_EXPIRATION cuando trae minutos', function () {
    $config = conVariableDeEntorno('SANCTUM_TOKEN_EXPIRATION', '60', fn () => require config_path('sanctum.php'));

    expect($config['expiration'])->toBe(60);
});

it('rechaza con 401 a un usuario con sesión web pero sin token', function () {
    $this->actingAs(User::factory()->create(), 'web');

    $response = $this->getJson('/api/v1/prueba-token');

    $response->assertUnauthorized();
});

it('responde 404 en /sanctum/csrf-cookie porque no hay SPA con cookies', function () {
    $response = $this->get('/sanctum/csrf-cookie');

    $response->assertNotFound();
});
