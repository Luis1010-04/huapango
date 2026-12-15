<?php

use App\Enums\Accion;
use App\Enums\Modulo;
use App\Enums\Rol;
use App\Http\Middleware\ExigirPermiso;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/*
 * El middleware "permiso" exige las dos capas: el permiso del rol en la tabla central y la
 * habilidad del token para ese permiso en el ciclo actual. Las rutas se registran solo para esta
 * prueba, con el permiso que declara cada endpoint de docs/API.md §3: así se prueba la capa sola, sin
 * la Policy de cada endpoint.
 */

beforeEach(function () {
    Route::middleware('auth:sanctum')->prefix('api/v1/prueba-permiso')->group(function () {
        // Lecturas de la captura (registro:leer).
        Route::get('catalogos/estilos', fn () => response()->noContent())
            ->middleware(ExigirPermiso::para(Modulo::Configuracion, Accion::Ver));
        Route::get('mesa', fn () => response()->noContent())
            ->middleware(ExigirPermiso::para(Modulo::Configuracion, Accion::Ver));
        Route::get('tarjetas/{numero}', fn () => response()->noContent())
            ->middleware(ExigirPermiso::para(Modulo::Inscripciones, Accion::Ver));
        Route::get('parejas', fn () => response()->noContent())
            ->middleware(ExigirPermiso::para(Modulo::Inscripciones, Accion::Ver));

        // Escritura de la captura (registro:escribir).
        Route::post('parejas', fn () => response()->noContent())
            ->middleware(ExigirPermiso::para(Modulo::Inscripciones, Accion::Crear));

        // Permiso que la tabla concede al ADT, pero sin habilidad de token en este ciclo.
        Route::post('usuarios', fn () => response()->noContent())
            ->middleware(ExigirPermiso::para(Modulo::Usuarios, Accion::Crear));

        Route::get('mal-declarada', fn () => response()->noContent())
            ->middleware('permiso:inscripciones.borrar');
    });

    // Ruta que olvidó auth:sanctum: el middleware debe negar igual.
    Route::get('api/v1/prueba-permiso/sin-autenticacion', fn () => response()->noContent())
        ->middleware(ExigirPermiso::para(Modulo::Inscripciones, Accion::Crear));
});

/**
 * Autentica al usuario con un token que trae exactamente estas habilidades, sin pasar por la
 * validación del token (ValidarTokenDeAcceso), para probar sola la capa del middleware y del Gate.
 *
 * NO las juntes con las pruebas por Bearer de tests/Feature/SanctumTokenTest.php: por Bearer, un
 * token con habilidades que su rol no tiene (o con el comodín "*") recibe 401 antes de llegar aquí,
 * así que nunca probaría esta capa. Las dos capas se prueban por separado a propósito: si una se
 * rompe, la otra sigue negando.
 *
 * @param  list<string>  $habilidades
 */
function autenticadoConHabilidades(User $usuario, array $habilidades): TestCase
{
    $token = $usuario->createToken('tableta-prueba', $habilidades)->accessToken;

    return test()->actingAs($usuario->withAccessToken($token), 'sanctum');
}

dataset('lecturas de la captura', [
    'catálogo de estilos (configuracion.ver)' => ['/api/v1/prueba-permiso/catalogos/estilos'],
    'su mesa (configuracion.ver)' => ['/api/v1/prueba-permiso/mesa'],
    'una tarjeta (inscripciones.ver)' => ['/api/v1/prueba-permiso/tarjetas/12'],
    'parejas de su mesa (inscripciones.ver)' => ['/api/v1/prueba-permiso/parejas'],
]);

it('deja al capturador leer catálogos, su mesa, tarjetas y parejas con registro:leer', function (string $ruta) {
    $token = tokenDe(usuarioConRol(Rol::Capturador));

    $response = $this->withToken($token)->getJson($ruta);

    $response->assertNoContent();
})->with('lecturas de la captura');

it('responde 403 al capturador en las lecturas si su token no trae registro:leer', function (string $ruta) {
    $token = tokenDe(usuarioConRol(Rol::Capturador), habilidades: ['registro:escribir']);

    $response = $this->withToken($token)->getJson($ruta);

    $response->assertForbidden()->assertJson(['codigo' => 'sin_permiso']);
})->with('lecturas de la captura');

it('deja a ENC, ORG, AUD y COB leer en M03 y, en M01, solo a los que la tabla les da V', function (Rol $rol, int $estadoEnConfiguracion) {
    $token = tokenDe(usuarioConRol($rol));

    $this->withToken($token)->getJson('/api/v1/prueba-permiso/parejas')->assertNoContent();
    $this->withToken($token)->getJson('/api/v1/prueba-permiso/catalogos/estilos')->assertStatus($estadoEnConfiguracion);
})->with([
    'encargado_evento' => [Rol::EncargadoEvento, 204],
    'organizador' => [Rol::Organizador, 204],
    'auditor' => [Rol::Auditor, 403],
    'cobrador' => [Rol::Cobrador, 403],
]);

it('niega a ENC, ORG, AUD y COB por la habilidad del token aunque la tabla les dé V en inscripciones', function (Rol $rol) {
    $usuario = usuarioConRol($rol);
    $token = tokenDe($usuario, habilidades: []);

    $response = $this->withToken($token)->getJson('/api/v1/prueba-permiso/parejas');

    expect(Gate::forUser($usuario)->allows('inscripciones.ver'))->toBeTrue('La tabla sí les da V en M03');
    $response->assertForbidden();
})->with(rolesComoDataset([Rol::EncargadoEvento, Rol::Organizador, Rol::Auditor, Rol::Cobrador]));

it('deja registrar parejas al capturador, que tiene el permiso y la habilidad registro:escribir', function () {
    $token = tokenDe(usuarioConRol(Rol::Capturador));

    $response = $this->withToken($token)->postJson('/api/v1/prueba-permiso/parejas');

    $response->assertNoContent();
});

it('responde 403 a los roles que la tabla no deja capturar inscripciones', function (Rol $rol) {
    $token = tokenDe(usuarioConRol($rol));

    $response = $this->withToken($token)->postJson('/api/v1/prueba-permiso/parejas');

    $response->assertForbidden()->assertJson(['codigo' => 'sin_permiso']);
})->with(rolesComoDataset(array_values(array_filter(Rol::cases(), fn (Rol $rol) => $rol !== Rol::Capturador))));

it('responde 403 al capturador si su token no trae registro:escribir', function () {
    $token = tokenDe(usuarioConRol(Rol::Capturador), habilidades: ['registro:leer']);

    $response = $this->withToken($token)->postJson('/api/v1/prueba-permiso/parejas');

    $response->assertForbidden();
});

dataset('lecturas de M03', [
    'una tarjeta (inscripciones.ver)' => ['/api/v1/prueba-permiso/tarjetas/12'],
    'parejas (inscripciones.ver)' => ['/api/v1/prueba-permiso/parejas'],
]);

// Capa del Gate: el token SÍ trae la habilidad que exige el permiso, y la tabla niega al rol. Por
// Bearer estos tokens reciben 401 antes de llegar aquí (SanctumTokenTest). Ver autenticadoConHabilidades().
it('responde 403 en problem+json a JUR, MC y ADT en las lecturas de M03 aunque su token traiga registro:leer', function (Rol $rol, string $ruta) {
    $usuario = usuarioConRol($rol);

    $response = autenticadoConHabilidades($usuario, ['registro:leer'])->getJson($ruta);

    $response->assertForbidden()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJson(['codigo' => 'sin_permiso']);
})->with(rolesComoDataset([Rol::Jurado, Rol::MaestroCeremonia, Rol::AdministradorTecnico]))
    ->with('lecturas de M03');

it('responde 403 en problem+json a JUR, MC, ORG, AUD, COB y ENC en POST /parejas aunque su token traiga registro:escribir', function (Rol $rol) {
    $usuario = usuarioConRol($rol);

    $response = autenticadoConHabilidades($usuario, ['registro:escribir'])->postJson('/api/v1/prueba-permiso/parejas');

    $response->assertForbidden()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJson(['codigo' => 'sin_permiso']);
})->with(rolesComoDataset([
    Rol::Jurado, Rol::MaestroCeremonia, Rol::Organizador, Rol::Auditor, Rol::Cobrador, Rol::EncargadoEvento,
]));

// Capa del middleware: por Bearer, estos tokens ya reciben 401 (SanctumTokenTest). Ver autenticadoConHabilidades().
it('responde 403 al capturador con un token comodín «*», que no concede ninguna habilidad', function () {
    $capturador = usuarioConRol(Rol::Capturador);

    $response = autenticadoConHabilidades($capturador, ['*'])->postJson('/api/v1/prueba-permiso/parejas');

    $response->assertForbidden()->assertJson(['codigo' => 'sin_permiso']);
});

it('responde 403 en un permiso sin habilidad de token en este ciclo, aunque la tabla lo conceda', function () {
    $administrador = usuarioConRol(Rol::AdministradorTecnico);

    $response = autenticadoConHabilidades($administrador, ['registro:leer', 'registro:escribir'])
        ->postJson('/api/v1/prueba-permiso/usuarios');

    expect(Gate::forUser($administrador)->allows('usuarios.crear'))->toBeTrue();
    $response->assertForbidden();
});

it('responde 401 en una ruta que olvidó auth:sanctum, aunque el token sea válido', function () {
    $token = tokenDe(usuarioConRol(Rol::Capturador));

    $response = $this->withToken($token)->getJson('/api/v1/prueba-permiso/sin-autenticacion');

    $response->assertUnauthorized()->assertJson(['codigo' => 'no_autenticado']);
});

it('responde 500 y no deja pasar una ruta que declara un permiso que no existe', function () {
    config(['app.debug' => false]);
    $token = tokenDe(usuarioConRol(Rol::Capturador));

    $response = $this->withToken($token)->getJson('/api/v1/prueba-permiso/mal-declarada');

    $response->assertInternalServerError()->assertJson(['codigo' => 'error_interno']);
});
