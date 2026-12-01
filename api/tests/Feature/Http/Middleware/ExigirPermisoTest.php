<?php

use App\Enums\Accion;
use App\Enums\Modulo;
use App\Enums\Rol;
use App\Http\Middleware\ExigirPermiso;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

/*
 * El middleware "permiso" exige las dos capas: el permiso del rol en la tabla central y la
 * habilidad del token para ese permiso en el ciclo actual. Aún no hay endpoints de dominio:
 * las rutas se registran solo para esta prueba.
 */

beforeEach(function () {
    Route::middleware('auth:sanctum')->prefix('api/v1/prueba-permiso')->group(function () {
        Route::post('inscripciones', fn () => response()->noContent())
            ->middleware(ExigirPermiso::para(Modulo::Inscripciones, Accion::Crear));
        Route::get('inscripciones', fn () => response()->noContent())
            ->middleware(ExigirPermiso::para(Modulo::Inscripciones, Accion::Ver));
        Route::get('configuracion', fn () => response()->noContent())
            ->middleware(ExigirPermiso::para(Modulo::Configuracion, Accion::Ver));
        Route::get('mal-declarada', fn () => response()->noContent())
            ->middleware('permiso:inscripciones.borrar');
    });

    // Ruta que olvidó auth:sanctum: el middleware debe negar igual.
    Route::get('api/v1/prueba-permiso/sin-autenticacion', fn () => response()->noContent())
        ->middleware(ExigirPermiso::para(Modulo::Inscripciones, Accion::Crear));
});

it('deja pasar al capturador, que tiene el permiso y la habilidad registro:escribir', function () {
    $token = tokenDe(usuarioConRol(Rol::Capturador));

    $response = $this->withToken($token)->postJson('/api/v1/prueba-permiso/inscripciones');

    $response->assertNoContent();
});

it('responde 403 a los roles que la tabla no deja capturar inscripciones', function (Rol $rol) {
    $token = tokenDe(usuarioConRol($rol));

    $response = $this->withToken($token)->postJson('/api/v1/prueba-permiso/inscripciones');

    $response->assertForbidden()->assertJson(['codigo' => 'sin_permiso']);
})->with(rolesComoDataset(array_values(array_filter(Rol::cases(), fn (Rol $rol) => $rol !== Rol::Capturador))));

it('responde 403 a ENC, ORG, AUD y COB al ver inscripciones porque su token no trae habilidades', function (Rol $rol) {
    $usuario = usuarioConRol($rol);
    $token = tokenDe($usuario);

    $response = $this->withToken($token)->getJson('/api/v1/prueba-permiso/inscripciones');

    expect(Gate::forUser($usuario)->allows('inscripciones.ver'))->toBeTrue('La tabla sí les da V en M03');
    $response->assertForbidden()->assertJson(['codigo' => 'sin_permiso']);
})->with(rolesComoDataset([Rol::EncargadoEvento, Rol::Organizador, Rol::Auditor, Rol::Cobrador]));

it('responde 403 al capturador si su token no trae la habilidad', function () {
    $token = tokenDe(usuarioConRol(Rol::Capturador), habilidades: ['registro:leer']);

    $response = $this->withToken($token)->postJson('/api/v1/prueba-permiso/inscripciones');

    $response->assertForbidden();
});

it('responde 403 al capturador con un token comodín «*», que no concede ninguna habilidad', function () {
    $token = tokenDe(usuarioConRol(Rol::Capturador), habilidades: ['*']);

    $response = $this->withToken($token)->postJson('/api/v1/prueba-permiso/inscripciones');

    $response->assertForbidden();
});

it('responde 403 en un permiso sin habilidad de token en este ciclo, aunque la tabla lo conceda', function () {
    $administrador = usuarioConRol(Rol::AdministradorTecnico);
    $token = tokenDe($administrador, habilidades: ['*']);

    $response = $this->withToken($token)->getJson('/api/v1/prueba-permiso/configuracion');

    expect(Gate::forUser($administrador)->allows('configuracion.ver'))->toBeTrue();
    $response->assertForbidden();
});

it('responde 401 en una ruta que olvidó auth:sanctum, aunque el token sea válido', function () {
    $token = tokenDe(usuarioConRol(Rol::Capturador));

    $response = $this->withToken($token)->getJson('/api/v1/prueba-permiso/sin-autenticacion');

    $response->assertUnauthorized()->assertJson(['codigo' => 'no_autenticado']);
});

it('responde 500 y no deja pasar una ruta que declara un permiso que no existe', function () {
    config(['app.debug' => false]);
    $token = tokenDe(usuarioConRol(Rol::Capturador), habilidades: ['*']);

    $response = $this->withToken($token)->getJson('/api/v1/prueba-permiso/mal-declarada');

    $response->assertInternalServerError()->assertJson(['codigo' => 'error_interno']);
});
