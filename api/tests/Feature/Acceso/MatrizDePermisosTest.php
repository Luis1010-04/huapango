<?php

use App\Domain\Acceso\MatrizPermisos;
use App\Domain\Acceso\Permiso;
use App\Enums\Rol;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/*
 * Prueba de matriz de permisos (AGENTS.md §10): para cada rol y cada permiso (módulo × acción de
 * docs/SRS.md §7), el Gate concede o niega exactamente lo que dice la tabla central. Que la tabla
 * sea la del SRS lo prueba tests/Unit/Domain/Acceso/MatrizPermisosTest.php.
 */

it('concede por Gate exactamente lo que dice la tabla central', function (Rol $rol) {
    $usuario = User::factory()->make(['role' => $rol]);

    $concedidos = collect(Permiso::todos())
        ->filter(fn (Permiso $permiso) => Gate::forUser($usuario)->allows($permiso->clave()))
        ->map(fn (Permiso $permiso) => $permiso->clave())
        ->values()
        ->all();

    $segunLaTabla = collect(Permiso::todos())
        ->filter(fn (Permiso $permiso) => MatrizPermisos::permite($rol, $permiso))
        ->map(fn (Permiso $permiso) => $permiso->clave())
        ->values()
        ->all();

    expect($concedidos)->toBe($segunLaTabla)->not->toBeEmpty();
})->with(rolesComoDataset());

it('niega por Gate un permiso que no existe en la tabla, también al administrador técnico', function () {
    $administrador = User::factory()->make(['role' => Rol::AdministradorTecnico]);

    expect(Gate::forUser($administrador)->allows('inscripciones.borrar'))->toBeFalse()
        ->and(Gate::forUser($administrador)->allows('parejas.crear'))->toBeFalse();
});
