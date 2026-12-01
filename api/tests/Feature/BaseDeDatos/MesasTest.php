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

it('rechaza un rango de tarjetas invertido', function () {
    esperarRechazo('mesas_rango_check', fn () => Mesa::factory()->create(['tarjeta_desde' => 500, 'tarjeta_hasta' => 251]));
});

it('rechaza una mesa con una categoría de otro concurso', function () {
    $concurso = Concurso::factory()->create();
    $categoriaAjena = Categoria::factory()->create();

    esperarRechazo('mesas_concurso_id_categoria_id_foreign', fn () => Mesa::factory()->create([
        'concurso_id' => $concurso->id,
        'categoria_id' => $categoriaAjena->id,
    ]));
});
