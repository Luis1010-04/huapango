<?php

use App\Enums\EventoAcceso;
use App\Enums\Rol;
use App\Models\Bitacora;
use Laravel\Sanctum\PersonalAccessToken;

/*
 * POST /api/v1/auth/logout: revoca solo el token del dispositivo actual.
 */

it('revoca solo el token del dispositivo actual', function () {
    $usuario = usuarioConRol(Rol::Capturador);
    $tableta1 = tokenDe($usuario, dispositivo: 'tableta-1');
    $tableta2 = tokenDe($usuario, dispositivo: 'tableta-2');

    $response = $this->withToken($tableta1)->postJson('/api/v1/auth/logout');

    $response->assertNoContent();
    expect(PersonalAccessToken::findToken($tableta1))->toBeNull()
        ->and(PersonalAccessToken::findToken($tableta2))->not->toBeNull();

    // El guard de Sanctum recuerda al usuario dentro de la misma prueba: se olvida entre peticiones.
    $this->app['auth']->forgetGuards();
    $this->withToken($tableta1)->getJson('/api/v1/auth/me')->assertUnauthorized();
    $this->app['auth']->forgetGuards();
    $this->withToken($tableta2)->getJson('/api/v1/auth/me')->assertOk();
});

it('registra el logout en la bitácora con el dispositivo y la IP', function () {
    $usuario = usuarioConRol(Rol::Cobrador);
    $token = tokenDe($usuario, dispositivo: 'caja-1');

    $this->withServerVariables(['REMOTE_ADDR' => '192.168.1.40'])->withToken($token)->postJson('/api/v1/auth/logout')->assertNoContent();

    $registro = Bitacora::query()->sole();
    expect($registro->accion)->toBe(EventoAcceso::Logout->value)
        ->and($registro->user_id)->toBe($usuario->id)
        ->and($registro->entidad)->toBe('users')
        ->and($registro->entidad_id)->toBe($usuario->id)
        ->and($registro->dispositivo)->toBe('caja-1')
        ->and($registro->ip)->toBe('192.168.1.40');
});

it('responde 401 no_autenticado sin token', function () {
    $response = $this->postJson('/api/v1/auth/logout');

    $response->assertUnauthorized()->assertJson(['codigo' => 'no_autenticado']);
});
