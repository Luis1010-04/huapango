<?php

use App\Enums\EventoAcceso;
use App\Enums\MotivoLoginFallido;
use App\Enums\Rol;
use App\Models\Bitacora;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Sleep;

/*
 * El acceso deja huella en la bitácora: login exitoso, login fallido (con su motivo), bloqueo y
 * logout, con IP, dispositivo y origen (despues.origen = "api"). Nunca el PIN ni el token.
 */

beforeEach(function () {
    Sleep::fake();
    config(['acceso.max_intentos' => 3, 'acceso.bloqueo_minutos' => 15]);
    $this->travelTo('2027-02-05 10:00:00');
});

/**
 * La bitácora completa, en orden, con las columnas que interesan.
 *
 * @return list<array<string, mixed>>
 */
function bitacoraDeAcceso(): array
{
    return Bitacora::query()->orderBy('id')->get()
        ->map(fn (Bitacora $registro) => $registro->only(['accion', 'motivo', 'user_id', 'entidad_id', 'antes', 'despues', 'dispositivo']))
        ->all();
}

it('registra los fallos, el bloqueo, el login exitoso y el logout de un usuario', function () {
    $usuario = usuarioConRol(Rol::Capturador, ['username' => 'cap-infantil', 'password' => PIN_CORRECTO]);

    intentarLogin('cap-infantil', PIN_INCORRECTO, 'tableta-1');
    intentarLogin('cap-infantil', PIN_INCORRECTO, 'tableta-1');
    intentarLogin('cap-infantil', PIN_INCORRECTO, 'tableta-1')->assertTooManyRequests();
    intentarLogin('cap-infantil', PIN_CORRECTO, 'tableta-1')->assertTooManyRequests();
    $this->travel(15)->minutes();
    $token = (string) intentarLogin('cap-infantil', PIN_CORRECTO, 'tableta-1')->assertOk()->json('data.token');
    $this->withToken($token)->postJson('/api/v1/auth/logout')->assertNoContent();

    $fallo = fn (MotivoLoginFallido $motivo, ?int $intentos) => [
        'accion' => EventoAcceso::LoginFallido->value,
        'motivo' => $motivo->value,
        'user_id' => null,
        'entidad_id' => $usuario->id,
        'antes' => null,
        'despues' => ($intentos === null ? [] : ['intentos_fallidos' => $intentos]) + ['origen' => 'api'],
        'dispositivo' => 'tableta-1',
    ];
    expect(bitacoraDeAcceso())->toEqual([
        $fallo(MotivoLoginFallido::PinIncorrecto, 1),
        $fallo(MotivoLoginFallido::PinIncorrecto, 2),
        $fallo(MotivoLoginFallido::PinIncorrecto, 3),
        [
            'accion' => EventoAcceso::Bloqueo->value,
            'motivo' => null,
            'user_id' => null,
            'entidad_id' => $usuario->id,
            'antes' => ['bloqueado_hasta' => null],
            'despues' => ['bloqueado_hasta' => '2027-02-05T10:15:00Z', 'intentos_fallidos' => 3, 'origen' => 'api'],
            'dispositivo' => 'tableta-1',
        ],
        $fallo(MotivoLoginFallido::UsuarioBloqueado, null),
        [
            'accion' => EventoAcceso::LoginExitoso->value,
            'motivo' => null,
            'user_id' => $usuario->id,
            'entidad_id' => $usuario->id,
            'antes' => null,
            'despues' => ['origen' => 'api'],
            'dispositivo' => 'tableta-1',
        ],
        [
            'accion' => EventoAcceso::Logout->value,
            'motivo' => null,
            'user_id' => $usuario->id,
            'entidad_id' => $usuario->id,
            'antes' => null,
            'despues' => ['origen' => 'api'],
            'dispositivo' => 'tableta-1',
        ],
    ]);
});

it('registra el motivo del fallo de un usuario inexistente o inactivo, sin guardar el usuario intentado', function () {
    $inactivo = User::factory()->inactivo()->create(['username' => 'baja', 'password' => PIN_CORRECTO]);

    intentarLogin('no-existe', PIN_INCORRECTO)->assertUnauthorized();
    intentarLogin('baja', PIN_CORRECTO)->assertUnauthorized();

    expect(Bitacora::query()->orderBy('id')->get(['motivo', 'entidad_id', 'despues'])->toArray())->toEqual([
        ['motivo' => MotivoLoginFallido::UsuarioInexistente->value, 'entidad_id' => null, 'despues' => ['origen' => 'api']],
        ['motivo' => MotivoLoginFallido::UsuarioInactivo->value, 'entidad_id' => $inactivo->id, 'despues' => ['intentos_fallidos' => 1, 'origen' => 'api']],
    ])
        ->and(DB::table('bitacora')->get()->toJson())->not->toContain('no-existe');
});

it('no guarda el PIN ni el token en la bitácora', function () {
    usuarioConRol(Rol::Capturador, ['username' => 'cap-adulto', 'password' => PIN_CORRECTO]);

    intentarLogin('cap-adulto', PIN_INCORRECTO)->assertUnauthorized();
    $token = (string) intentarLogin('cap-adulto', PIN_CORRECTO)->assertOk()->json('data.token');
    $this->withToken($token)->postJson('/api/v1/auth/logout')->assertNoContent();

    $todo = DB::table('bitacora')->get()->toJson();
    [, $secreto] = explode('|', $token, 2);
    expect(DB::table('bitacora')->count())->toBe(3)
        ->and($todo)->not->toContain(PIN_CORRECTO)
        ->and($todo)->not->toContain(PIN_INCORRECTO)
        ->and($todo)->not->toContain($secreto)
        ->and($todo)->not->toContain(hash('sha256', $secreto));
});
