<?php

use App\Models\Categoria;
use App\Models\Concurso;
use App\Models\Mesa;

/*
 * Rangos de tarjetas por mesa: válidos y sin traslape dentro del concurso.
 */

it('rechaza una mesa cuyo rango de tarjetas se traslapa con otra del concurso', function () {
    $concurso = Concurso::factory()->create();
    Mesa::factory()->create(['concurso_id' => $concurso->id, 'tarjeta_desde' => 1, 'tarjeta_hasta' => 250]);

    esperarRechazo('mesas_rangos_sin_traslape', fn () => Mesa::factory()->create([
        'concurso_id' => $concurso->id,
        'tarjeta_desde' => 250,
        'tarjeta_hasta' => 500,
    ]));
});

it('rechaza un rango de tarjetas invertido o que empieza antes del 1', function (int $desde, int $hasta) {
    esperarRechazo('mesas_rango_check', fn () => Mesa::factory()->create(['tarjeta_desde' => $desde, 'tarjeta_hasta' => $hasta]));
})->with([
    'invertido' => [500, 251],
    'desde cero' => [0, 250],
]);

it('rechaza una mesa cuyo rango invade la reserva central', function (int $desde, int $hasta) {
    $concurso = Concurso::factory()->conReserva(751, 800)->create();

    esperarRechazo('mesas_fuera_de_reserva', fn () => Mesa::factory()->create([
        'concurso_id' => $concurso->id,
        'tarjeta_desde' => $desde,
        'tarjeta_hasta' => $hasta,
    ]));
})->with([
    'toca el inicio' => [501, 751],
    'toca el final' => [800, 900],
    'dentro' => [760, 770],
    'la cubre' => [700, 900],
]);

it('rechaza ampliar el rango de una mesa hasta la reserva central', function () {
    $concurso = Concurso::factory()->conReserva(751, 800)->create();
    $mesa = Mesa::factory()->create(['concurso_id' => $concurso->id, 'tarjeta_desde' => 501, 'tarjeta_hasta' => 750]);

    esperarRechazo('mesas_fuera_de_reserva', fn () => $mesa->update(['tarjeta_hasta' => 760]));

    expect($mesa->fresh()?->tarjeta_hasta)->toBe(750);
});

it('acepta mesas contiguas a la reserva central', function () {
    $concurso = Concurso::factory()->conReserva(751, 800)->create();

    Mesa::factory()->create(['concurso_id' => $concurso->id, 'tarjeta_desde' => 501, 'tarjeta_hasta' => 750]);
    Mesa::factory()->create(['concurso_id' => $concurso->id, 'tarjeta_desde' => 801, 'tarjeta_hasta' => 900]);

    expect($concurso->mesas()->count())->toBe(2);
});

it('no limita los rangos de las mesas si el concurso no tiene reserva', function () {
    $concurso = Concurso::factory()->create();

    Mesa::factory()->create(['concurso_id' => $concurso->id, 'tarjeta_desde' => 1, 'tarjeta_hasta' => 800]);

    expect($concurso->mesas()->count())->toBe(1);
});

it('rechaza mover la reserva central sobre el rango de una mesa', function () {
    $concurso = Concurso::factory()->conReserva(751, 800)->create();
    Mesa::factory()->create(['concurso_id' => $concurso->id, 'tarjeta_desde' => 501, 'tarjeta_hasta' => 750]);

    esperarRechazo('concursos_reserva_sin_mesas', fn () => $concurso->update(['reserva_desde' => 700]));

    expect($concurso->fresh()?->reserva_desde)->toBe(751);
});

it('rechaza una mesa con una categoría de otro concurso', function () {
    $concurso = Concurso::factory()->create();
    $categoriaAjena = Categoria::factory()->create();

    esperarRechazo('mesas_concurso_id_categoria_id_foreign', fn () => Mesa::factory()->create([
        'concurso_id' => $concurso->id,
        'categoria_id' => $categoriaAjena->id,
    ]));
});
