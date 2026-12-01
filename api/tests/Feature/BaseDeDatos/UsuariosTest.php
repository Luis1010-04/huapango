<?php

use App\Enums\Rol;
use App\Models\Mesa;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/*
 * Un capturador siempre tiene mesa y ningún otro rol la tiene (users_capturador_mesa_check).
 */

it('rechaza un capturador sin mesa', function () {
    esperarRechazo('users_capturador_mesa_check', fn () => User::factory()->create([
        'role' => Rol::Capturador,
        'mesa_id' => null,
    ]));

    expect(User::query()->count())->toBe(0);
});

it('rechaza una mesa en el rol que no es capturador', function (Rol $rol) {
    $mesa = Mesa::factory()->create();

    esperarRechazo('users_capturador_mesa_check', fn () => User::factory()->create([
        'role' => $rol,
        'mesa_id' => $mesa->id,
    ]));

    expect(User::query()->count())->toBe(0);
})->with(collect(Rol::cases())
    ->reject(fn (Rol $rol) => $rol === Rol::Capturador)
    ->mapWithKeys(fn (Rol $rol) => [$rol->value => [$rol]])
    ->all());

it('acepta un capturador con su mesa', function () {
    $mesa = Mesa::factory()->create();

    $capturador = User::factory()->capturador($mesa)->create();

    expect($capturador->fresh()?->mesa_id)->toBe($mesa->id);
});

it('rechaza un rol que no existe', function () {
    esperarRechazo('users_role_check', fn () => DB::table('users')->insert([
        'username' => 'invitado',
        'nombre' => 'Invitado',
        'password' => 'x',
        'role' => 'invitado',
    ]));
});

it('rechaza un nombre de usuario con mayúsculas o en blanco', function (string $username) {
    esperarRechazo('users_username_check', fn () => User::factory()->create(['username' => $username]));
})->with([
    'mayúsculas' => ['Capturador1'],
    'vacío' => [''],
    'espacios' => ['   '],
    'tabulador' => ["\t"],
]);

it('rechaza un estado que no existe', function () {
    $usuario = User::factory()->create();

    esperarRechazo('users_estado_check', fn () => DB::table('users')->where('id', $usuario->id)->update(['estado' => 'borrado']));
});

it('rechaza intentos fallidos negativos', function () {
    $usuario = User::factory()->create();

    esperarRechazo('users_intentos_fallidos_check', fn () => DB::table('users')->where('id', $usuario->id)->update(['intentos_fallidos' => -1]));
});
