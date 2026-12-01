<?php

use App\Enums\EstadoPareja;
use App\Models\Mesa;
use App\Models\Pareja;
use App\Models\Tarjeta;

/*
 * Una tarjeta pertenece a una sola pareja ACTIVA (índice único parcial). Si la pareja se da de
 * baja (borrado lógico), el número se libera. Corregir el número es un UPDATE (la bitácora la
 * escribirá la acción de corrección).
 */

it('rechaza la misma tarjeta en dos parejas activas', function () {
    $tarjeta = Tarjeta::factory()->create();
    Pareja::factory()->conTarjeta($tarjeta)->create();

    esperarRechazo('parejas_tarjeta_activa_unique', fn () => Pareja::factory()->conTarjeta($tarjeta)->create());

    expect(Pareja::query()->where('tarjeta_id', $tarjeta->id)->count())->toBe(1);
});

it('permite la misma tarjeta si la pareja anterior está inactiva (borrado lógico)', function () {
    $tarjeta = Tarjeta::factory()->create();
    Pareja::factory()->conTarjeta($tarjeta)->inactiva()->create();

    Pareja::factory()->conTarjeta($tarjeta)->create();

    $estados = Pareja::query()->where('tarjeta_id', $tarjeta->id)->orderBy('id')->pluck('estado')->all();
    expect($estados)->toBe([EstadoPareja::Inactiva, EstadoPareja::Activa]);
});

it('corrige el número de tarjeta con un UPDATE cuando el nuevo número está libre', function () {
    $pareja = Pareja::factory()->create();
    $correcta = Tarjeta::factory()->create(['concurso_id' => $pareja->concurso_id]);

    $pareja->update(['tarjeta_id' => $correcta->id]);

    expect($pareja->fresh()?->tarjeta_id)->toBe($correcta->id);
});

it('rechaza corregir el número a una tarjeta que tiene otra pareja activa', function () {
    $pareja = Pareja::factory()->create();
    $otra = Pareja::factory()->create(['concurso_id' => $pareja->concurso_id]);
    $original = $pareja->tarjeta_id;

    esperarRechazo('parejas_tarjeta_activa_unique', fn () => $pareja->update(['tarjeta_id' => $otra->tarjeta_id]));

    expect($pareja->fresh()?->tarjeta_id)->toBe($original);
});

it('rechaza una tarjeta de otro concurso', function () {
    $pareja = Pareja::factory()->create();
    $ajena = Tarjeta::factory()->create();

    esperarRechazo('parejas_concurso_id_tarjeta_id_foreign', fn () => $pareja->update(['tarjeta_id' => $ajena->id]));
});

it('rechaza reactivar una pareja si su tarjeta ya la tiene otra pareja activa', function () {
    $tarjeta = Tarjeta::factory()->create();
    $baja = Pareja::factory()->conTarjeta($tarjeta)->inactiva()->create();
    Pareja::factory()->conTarjeta($tarjeta)->create();

    esperarRechazo('parejas_tarjeta_activa_unique', fn () => $baja->update(['estado' => EstadoPareja::Activa]));

    expect($baja->fresh()?->estado)->toBe(EstadoPareja::Inactiva);
});

it('rechaza un número de tarjeta menor que 1', function (int $numero) {
    esperarRechazo('tarjetas_numero_check', fn () => Tarjeta::factory()->create(['numero' => $numero]));
})->with([
    'cero' => [0],
    'negativo' => [-1],
]);

it('rechaza una tarjeta asignada a una mesa de otro concurso', function () {
    $mesaAjena = Mesa::factory()->create();

    esperarRechazo('tarjetas_concurso_id_mesa_id_foreign', fn () => Tarjeta::factory()->create(['mesa_id' => $mesaAjena->id]));
});

it('rechaza dos tarjetas con el mismo número en un concurso', function () {
    $tarjeta = Tarjeta::factory()->create();

    esperarRechazo('tarjetas_concurso_id_numero_unique', fn () => Tarjeta::factory()->create([
        'concurso_id' => $tarjeta->concurso_id,
        'numero' => $tarjeta->numero,
    ]));
});
