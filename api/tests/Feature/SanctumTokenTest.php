<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    // El API aún no tiene endpoints: una ruta protegida solo para esta prueba.
    Route::middleware('auth:sanctum')->get('/api/v1/prueba-token', fn () => response()->noContent());
});

it('acepta un token a las 11 h 59 min de emitido', function () {
    $this->travelTo('2027-02-05 10:00:00');
    $token = User::factory()->create()->createToken('tableta-mesa-1')->plainTextToken;
    $this->travelTo('2027-02-05 21:59:00');

    $response = $this->withToken($token)->getJson('/api/v1/prueba-token');

    $response->assertNoContent();
});

it('rechaza con 401 un token a las 12 h 01 min de emitido', function () {
    $this->travelTo('2027-02-05 10:00:00');
    $token = User::factory()->create()->createToken('tableta-mesa-1')->plainTextToken;
    $this->travelTo('2027-02-05 22:01:00');

    $response = $this->withToken($token)->getJson('/api/v1/prueba-token');

    $response->assertUnauthorized();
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
