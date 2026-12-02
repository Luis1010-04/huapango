<?php

use App\Enums\EventoAcceso;
use App\Enums\Rol;
use App\Models\Bitacora;
use App\Models\User;

/*
 * usuarios:desbloquear {username} --quien= --motivo= (make desbloquear USUARIO=... QUIEN=... MOTIVO=...):
 * quita el bloqueo por intentos fallidos y lo registra en la bitácora con quién lo autoriza y el motivo.
 */

/**
 * Capturador bloqueado por 5 intentos fallidos desde 2027-02-05 10:00 UTC.
 */
function capturadorBloqueado(): User
{
    test()->travelTo('2027-02-05 10:00:00');
    $usuario = usuarioConRol(Rol::Capturador, ['username' => 'cap-adulto']);
    $usuario->intentos_fallidos = 5;
    $usuario->bloqueado_hasta = now()->addMinutes(15);
    $usuario->save();

    return $usuario;
}

it('quita el bloqueo, reinicia el contador y registra en la bitácora quién lo autoriza y el motivo', function (Rol $rol) {
    $usuario = capturadorBloqueado();
    $autoriza = usuarioConRol($rol, ['username' => 'responsable']);

    $this->artisan('usuarios:desbloquear', ['username' => 'CAP-Adulto', '--quien' => 'Responsable', '--motivo' => 'Olvidó su PIN; lo confirmó en persona'])
        ->expectsOutputToContain('Usuario «cap-adulto» desbloqueado por «responsable»')
        ->assertSuccessful();

    $usuario->refresh();
    $registro = Bitacora::query()->sole();
    expect($usuario->intentos_fallidos)->toBe(0)
        ->and($usuario->bloqueado_hasta)->toBeNull()
        ->and($registro->accion)->toBe(EventoAcceso::Desbloqueo->value)
        ->and($registro->user_id)->toBe($autoriza->id)
        ->and($registro->entidad_id)->toBe($usuario->id)
        ->and($registro->antes)->toEqual(['intentos_fallidos' => 5, 'bloqueado_hasta' => '2027-02-05T10:15:00Z'])
        ->and($registro->despues)->toEqual(['intentos_fallidos' => 0, 'bloqueado_hasta' => null, 'origen' => 'consola'])
        ->and($registro->motivo)->toBe('Olvidó su PIN; lo confirmó en persona')
        ->and($registro->dispositivo)->toBe('consola');
})->with(rolesComoDataset([Rol::AdministradorTecnico, Rol::EncargadoEvento]));

it('guarda el motivo tal cual aunque traiga $, comillas y barras', function () {
    capturadorBloqueado();
    usuarioConRol(Rol::EncargadoEvento, ['username' => 'encargado']);
    $motivo = 'Pagó $5 de "reposición"; dijo: \'ya\' \\ $(whoami) `id`';

    $this->artisan('usuarios:desbloquear', ['username' => 'cap-adulto', '--quien' => 'encargado', '--motivo' => $motivo])
        ->assertSuccessful();

    expect(Bitacora::query()->sole()->motivo)->toBe($motivo);
});

it('termina con error y no cambia nada si falta el motivo', function (?string $motivo) {
    $usuario = capturadorBloqueado();
    usuarioConRol(Rol::EncargadoEvento, ['username' => 'encargado']);
    $opciones = ['username' => 'cap-adulto', '--quien' => 'encargado'] + ($motivo === null ? [] : ['--motivo' => $motivo]);

    $this->artisan('usuarios:desbloquear', $opciones)
        ->expectsOutputToContain('Indica el motivo')
        ->assertFailed();

    expect($usuario->refresh()->intentos_fallidos)->toBe(5)
        ->and(Bitacora::query()->count())->toBe(0);
})->with([
    'sin la opción' => [null],
    'vacío' => [''],
    'solo espacios' => ['   '],
]);

it('termina con error y no cambia nada si falta quién lo autoriza', function () {
    $usuario = capturadorBloqueado();

    $this->artisan('usuarios:desbloquear', ['username' => 'cap-adulto', '--motivo' => 'Olvidó su PIN'])
        ->expectsOutputToContain('Indica quién autoriza')
        ->assertFailed();

    expect($usuario->refresh()->intentos_fallidos)->toBe(5)
        ->and(Bitacora::query()->count())->toBe(0);
});

it('termina con error y no cambia nada si quien autoriza no es un ADT o ENC activo', function (Closure $crearQuien) {
    $usuario = capturadorBloqueado();
    $crearQuien();

    $this->artisan('usuarios:desbloquear', ['username' => 'cap-adulto', '--quien' => 'responsable', '--motivo' => 'Olvidó su PIN'])
        ->expectsOutputToContain('«responsable» no puede autorizar desbloqueos')
        ->assertFailed();

    expect($usuario->refresh()->intentos_fallidos)->toBe(5)
        ->and(Bitacora::query()->count())->toBe(0);
})->with([
    'no existe' => [fn () => null],
    'administrador técnico inactivo' => [fn () => User::factory()->conRol(Rol::AdministradorTecnico)->inactivo()->create(['username' => 'responsable'])],
    ...collect(Rol::cases())
        ->reject(fn (Rol $rol) => in_array($rol, [Rol::AdministradorTecnico, Rol::EncargadoEvento], true))
        ->mapWithKeys(fn (Rol $rol) => [$rol->value => [fn () => usuarioConRol($rol, ['username' => 'responsable'])]])
        ->all(),
]);

it('no cambia nada ni escribe en la bitácora si el usuario no estaba bloqueado', function () {
    usuarioConRol(Rol::Auditor, ['username' => 'auditor']);
    usuarioConRol(Rol::EncargadoEvento, ['username' => 'encargado']);

    $this->artisan('usuarios:desbloquear', ['username' => 'auditor', '--quien' => 'encargado', '--motivo' => 'Revisión'])
        ->expectsOutputToContain('no tenía intentos fallidos ni bloqueo')
        ->assertSuccessful();

    expect(Bitacora::query()->count())->toBe(0);
});

it('termina con error si el usuario no existe', function () {
    usuarioConRol(Rol::EncargadoEvento, ['username' => 'encargado']);

    $this->artisan('usuarios:desbloquear', ['username' => 'no-existe', '--quien' => 'encargado', '--motivo' => 'Revisión'])
        ->expectsOutputToContain('No existe el usuario «no-existe»')
        ->assertFailed();

    expect(Bitacora::query()->count())->toBe(0);
});
