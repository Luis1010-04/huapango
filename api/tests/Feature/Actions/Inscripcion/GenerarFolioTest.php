<?php

use App\Actions\Inscripcion\GenerarFolio;
use App\Models\Concurso;
use Illuminate\Support\Facades\DB;

/*
 * La concurrencia real (varios procesos a la vez) se prueba en tests/Concurrencia.
 */

it('genera folios consecutivos con la clave del concurso', function () {
    $concurso = Concurso::factory()->create(['clave' => 'NF27']);
    $generar = app(GenerarFolio::class);

    $folios = [$generar->handle($concurso), $generar->handle($concurso), $generar->handle($concurso)];

    expect($folios)->toBe(['NF27-00001', 'NF27-00002', 'NF27-00003']);
});

it('lleva un contador independiente por concurso', function () {
    $nf27 = Concurso::factory()->create(['clave' => 'NF27']);
    $nf28 = Concurso::factory()->create(['clave' => 'NF28']);
    $generar = app(GenerarFolio::class);
    $generar->handle($nf27);
    $generar->handle($nf27);

    $folio = $generar->handle($nf28);

    expect($folio)->toBe('NF28-00001');
});

it('no consume el número si la transacción que lo pidió se revierte', function () {
    $concurso = Concurso::factory()->create(['clave' => 'NF27']);
    $generar = app(GenerarFolio::class);

    try {
        DB::transaction(function () use ($generar, $concurso) {
            $generar->handle($concurso);

            throw new RuntimeException('Falló el alta de la pareja');
        });
    } catch (RuntimeException) {
        // La transacción se revirtió, junto con el incremento del contador.
    }

    expect($generar->handle($concurso))->toBe('NF27-00001');
});
