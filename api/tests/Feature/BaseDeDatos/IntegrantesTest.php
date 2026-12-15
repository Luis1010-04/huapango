<?php

use App\Models\Categoria;
use App\Models\Concurso;
use App\Models\Integrante;
use App\Models\Pareja;
use Illuminate\Support\Facades\Schema;

/*
 * Edad entre 0 y 120 (el mínimo de 6 lo valida la regla de categorías) y posiciones 1 y 2.
 */

it('rechaza una edad fuera de 0 a 120', function (int $edad) {
    esperarRechazo('integrantes_edad_check', fn () => Integrante::factory()->create(['edad' => $edad]));
})->with([
    'negativa' => [-1],
    'mayor que 120' => [121],
]);

it('acepta las edades límite', function (int $edad) {
    $integrante = Integrante::factory()->create(['edad' => $edad]);

    expect($integrante->fresh()?->edad)->toBe($edad);
})->with([
    'cero' => [0],
    'ciento veinte' => [120],
]);

it('rechaza una posición distinta de 1 y 2', function (int $posicion) {
    esperarRechazo('integrantes_posicion_check', fn () => Integrante::factory()->create(['posicion' => $posicion]));
})->with([
    'tercera' => [3],
    'cero' => [0],
]);

it('rechaza dos integrantes en la misma posición de una pareja', function () {
    $pareja = Pareja::factory()->create();
    Integrante::factory()->create(['pareja_id' => $pareja->id, 'posicion' => 1]);

    esperarRechazo('integrantes_pareja_id_posicion_unique', fn () => Integrante::factory()->create([
        'pareja_id' => $pareja->id,
        'posicion' => 1,
    ]));
});

it('rechaza un integrante de una pareja de otro concurso', function () {
    $pareja = Pareja::factory()->create();
    $otroConcurso = Concurso::factory()->create();

    esperarRechazo('integrantes_concurso_id_pareja_id_foreign', fn () => Integrante::factory()->create([
        'pareja_id' => $pareja->id,
        'concurso_id' => $otroConcurso->id,
    ]));
});

it('rechaza una categoría por edad de otro concurso', function () {
    $categoriaAjena = Categoria::factory()->create();

    esperarRechazo('integrantes_concurso_id_categoria_edad_id_foreign', fn () => Integrante::factory()->create([
        'categoria_edad_id' => $categoriaAjena->id,
    ]));
});

it('acepta una categoría por edad del concurso de la pareja', function () {
    $pareja = Pareja::factory()->create();
    $categoria = Categoria::factory()->create(['concurso_id' => $pareja->concurso_id]);

    $integrante = Integrante::factory()->create(['pareja_id' => $pareja->id, 'categoria_edad_id' => $categoria->id]);

    expect($integrante->fresh()?->concurso_id)->toBe($pareja->concurso_id);
});

it('rechaza nombres o apellido paterno en blanco', function (string $campo, string $valor) {
    esperarRechazo('integrantes_nombre_check', fn () => Integrante::factory()->create([$campo => $valor]));
})->with([
    'nombres con espacios' => ['nombres', '   '],
    'nombres con tabulador' => ['nombres', "\t"],
    'apellido paterno vacío' => ['apellido_paterno', ''],
    'apellido paterno con espacios' => ['apellido_paterno', '   '],
    'apellido paterno con NBSP' => ['apellido_paterno', "\u{00A0}"],
]);

it('ya no tiene la marca de la hoja de pre-registro, y la migración que la quita se puede revertir', function () {
    $integrante = Integrante::factory()->create();
    $migracion = require database_path('migrations/2026_12_15_100000_eliminar_hoja_de_preregistro_de_integrantes.php');

    expect(Schema::hasColumn('integrantes', 'doc_hoja_preregistro'))->toBeFalse();

    $migracion->down();

    expect($integrante->fresh()?->getAttribute('doc_hoja_preregistro'))->toBeFalse();

    $migracion->up();

    expect(Schema::hasColumn('integrantes', 'doc_hoja_preregistro'))->toBeFalse();
});

it('acepta un integrante sin apellido materno', function () {
    $integrante = Integrante::factory()->create(['apellido_materno' => null]);

    expect($integrante->fresh()?->apellido_materno)->toBeNull();
});
