<?php

use App\Models\Categoria;
use App\Models\Concurso;

/*
 * Rangos de edad válidos y sin traslape dentro de un concurso (edad_max nulo = sin tope).
 */

it('rechaza una categoría cuyo rango de edad se traslapa con otra del concurso', function () {
    $concurso = Concurso::factory()->create();
    Categoria::factory()->create(['concurso_id' => $concurso->id, 'edad_min' => 6, 'edad_max' => 12]);

    esperarRechazo('categorias_rangos_sin_traslape', fn () => Categoria::factory()->create([
        'concurso_id' => $concurso->id,
        'edad_min' => 12,
        'edad_max' => 17,
    ]));
});

it('rechaza una categoría que cae dentro de otra sin tope de edad', function () {
    $concurso = Concurso::factory()->create();
    Categoria::factory()->create(['concurso_id' => $concurso->id, 'edad_min' => 18, 'edad_max' => null]);

    esperarRechazo('categorias_rangos_sin_traslape', fn () => Categoria::factory()->create([
        'concurso_id' => $concurso->id,
        'edad_min' => 30,
        'edad_max' => 40,
    ]));
});

it('acepta rangos contiguos (6–12, 13–17 y 18 en adelante)', function () {
    $concurso = Concurso::factory()->create();

    foreach ([[6, 12], [13, 17], [18, null]] as [$minima, $maxima]) {
        Categoria::factory()->create(['concurso_id' => $concurso->id, 'edad_min' => $minima, 'edad_max' => $maxima]);
    }

    expect($concurso->categorias()->count())->toBe(3);
});

it('acepta el mismo rango de edad en otro concurso', function () {
    Categoria::factory()->create(['edad_min' => 6, 'edad_max' => 12]);

    Categoria::factory()->create(['edad_min' => 6, 'edad_max' => 12]);

    expect(Categoria::query()->where('edad_min', 6)->count())->toBe(2);
});

it('rechaza una edad máxima menor que la mínima', function () {
    esperarRechazo('categorias_edad_max_check', fn () => Categoria::factory()->create(['edad_min' => 13, 'edad_max' => 12]));
});

it('rechaza una edad mínima negativa', function () {
    esperarRechazo('categorias_edad_min_check', fn () => Categoria::factory()->create(['edad_min' => -1, 'edad_max' => 5]));
});
