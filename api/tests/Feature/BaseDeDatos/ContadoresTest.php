<?php

use App\Models\Concurso;
use Illuminate\Support\Facades\DB;

/*
 * Contadores por concurso (folio): el valor nunca es negativo y hay uno por nombre y concurso.
 */

it('rechaza un contador negativo', function () {
    $concurso = Concurso::factory()->create();

    esperarRechazo('contadores_valor_check', fn () => DB::table('contadores')->insert([
        'concurso_id' => $concurso->id,
        'nombre' => 'folio',
        'valor' => -1,
    ]));
});

it('rechaza dos contadores con el mismo nombre en un concurso', function () {
    $concurso = Concurso::factory()->create();
    DB::table('contadores')->insert(['concurso_id' => $concurso->id, 'nombre' => 'folio', 'valor' => 1]);

    esperarRechazo('contadores_pkey', fn () => DB::table('contadores')->insert([
        'concurso_id' => $concurso->id,
        'nombre' => 'folio',
        'valor' => 1,
    ]));
});
