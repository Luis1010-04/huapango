<?php

use App\Enums\EstadoUsuario;
use App\Enums\Rol;
use App\Models\Mesa;
use App\Models\User;

/*
 * GET /api/v1/auth/me: usuario, rol, mesa (solo el capturador) y habilidades del token. Solo exige
 * un token válido: sirve a cualquier rol.
 */

it('devuelve al capturador con su mesa y las habilidades de su token', function () {
    $this->travelTo('2027-02-05 08:30:00');
    $mesa = Mesa::factory()->create(['nombre' => 'Mesa Juvenil', 'tarjeta_desde' => 251, 'tarjeta_hasta' => 500]);
    $capturador = User::factory()->capturador($mesa)->create(['username' => 'cap-juvenil', 'nombre' => 'Capturador Juvenil']);
    $token = tokenDe($capturador, dispositivo: 'tableta-juvenil');

    $response = $this->withToken($token)->getJson('/api/v1/auth/me');

    $response->assertOk()->assertExactJson(['data' => [
        'id' => $capturador->id,
        'username' => 'cap-juvenil',
        'nombre' => 'Capturador Juvenil',
        'rol' => 'capturador',
        'mesa' => [
            'id' => $mesa->id,
            'nombre' => 'Mesa Juvenil',
            'categoria' => ['clave' => $mesa->categoria->clave, 'nombre' => $mesa->categoria->nombre],
            'tarjeta_desde' => 251,
            'tarjeta_hasta' => 500,
        ],
        'habilidades' => ['registro:leer', 'registro:escribir'],
        'dispositivo' => 'tableta-juvenil',
        'expira_at' => '2027-02-05T20:30:00Z',
    ]]);
});

it('responde a cualquier rol, sin mesa salvo el capturador y con las habilidades de su token', function (Rol $rol) {
    $token = tokenDe(usuarioConRol($rol));

    $response = $this->withToken($token)->getJson('/api/v1/auth/me');

    $response->assertOk()
        ->assertJsonPath('data.rol', $rol->value)
        ->assertJsonPath('data.mesa', null)
        ->assertJsonPath('data.habilidades', $rol->habilidades());
})->with(rolesComoDataset(array_values(array_filter(Rol::cases(), fn (Rol $rol) => $rol !== Rol::Capturador))));

it('responde 401 no_autenticado sin token o con un token que no existe', function (?string $token) {
    $peticion = $token === null ? $this : $this->withToken($token);

    $response = $peticion->getJson('/api/v1/auth/me');

    $response->assertUnauthorized()->assertJson(['codigo' => 'no_autenticado']);
})->with([
    'sin token' => [null],
    'token inventado' => ['99|abcdefghijklmnopqrstuvwxyz0123456789ABCD'],
]);

it('responde 401 con un token que pasó las 12 horas', function () {
    $this->travelTo('2027-02-05 08:00:00');
    $token = tokenDe(usuarioConRol(Rol::Jurado));
    $this->travelTo('2027-02-05 20:01:00');

    $response = $this->withToken($token)->getJson('/api/v1/auth/me');

    $response->assertUnauthorized()->assertJson(['codigo' => 'no_autenticado']);
});

it('responde 401 con el token vigente de un usuario que pasó a inactivo', function () {
    $usuario = usuarioConRol(Rol::Organizador);
    $token = tokenDe($usuario);
    $usuario->estado = EstadoUsuario::Inactivo;
    $usuario->save();

    $response = $this->withToken($token)->getJson('/api/v1/auth/me');

    $response->assertUnauthorized()->assertJson(['codigo' => 'no_autenticado']);
});
