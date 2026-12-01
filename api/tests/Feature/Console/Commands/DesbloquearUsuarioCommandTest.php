<?php

use App\Enums\EventoAcceso;
use App\Enums\Rol;
use App\Models\Bitacora;

/*
 * usuarios:desbloquear {username} (make desbloquear USUARIO=...): quita el bloqueo por intentos
 * fallidos y lo registra en la bitácora.
 */

it('quita el bloqueo, reinicia el contador y lo registra en la bitácora', function () {
    $this->travelTo('2027-02-05 10:00:00');
    $usuario = usuarioConRol(Rol::Capturador, ['username' => 'cap-adulto']);
    $usuario->intentos_fallidos = 5;
    $usuario->bloqueado_hasta = now()->addMinutes(15);
    $usuario->save();

    $this->artisan('usuarios:desbloquear', ['username' => 'CAP-Adulto', '--motivo' => 'Olvidó su PIN; lo confirmó en persona'])
        ->expectsOutputToContain('Usuario «cap-adulto» desbloqueado')
        ->assertSuccessful();

    $usuario->refresh();
    $registro = Bitacora::query()->sole();
    expect($usuario->intentos_fallidos)->toBe(0)
        ->and($usuario->bloqueado_hasta)->toBeNull()
        ->and($registro->accion)->toBe(EventoAcceso::Desbloqueo->value)
        ->and($registro->entidad_id)->toBe($usuario->id)
        ->and($registro->antes)->toEqual(['intentos_fallidos' => 5, 'bloqueado_hasta' => '2027-02-05T10:15:00Z'])
        ->and($registro->despues)->toEqual(['intentos_fallidos' => 0, 'bloqueado_hasta' => null])
        ->and($registro->motivo)->toBe('Olvidó su PIN; lo confirmó en persona')
        ->and($registro->dispositivo)->toBe('consola');
});

it('no cambia nada ni escribe en la bitácora si el usuario no estaba bloqueado', function () {
    usuarioConRol(Rol::Auditor, ['username' => 'auditor']);

    $this->artisan('usuarios:desbloquear', ['username' => 'auditor'])
        ->expectsOutputToContain('no tenía intentos fallidos ni bloqueo')
        ->assertSuccessful();

    expect(Bitacora::query()->count())->toBe(0);
});

it('termina con error si el usuario no existe', function () {
    $this->artisan('usuarios:desbloquear', ['username' => 'no-existe'])
        ->expectsOutputToContain('No existe el usuario «no-existe»')
        ->assertFailed();

    expect(Bitacora::query()->count())->toBe(0);
});
