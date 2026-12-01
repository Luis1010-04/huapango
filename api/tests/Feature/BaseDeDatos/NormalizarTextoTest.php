<?php

use App\Models\Integrante;
use App\Models\Pareja;
use Illuminate\Support\Facades\DB;

/*
 * normalizar_texto(): sin acentos, minúsculas y espacios colapsados. La usan las columnas
 * generadas *_norm (duplicados, sugerencias y reparto de bloques).
 */

it('normaliza texto con acentos, eñes, mayúsculas y espacios', function (?string $entrada, ?string $esperado) {
    $resultado = DB::scalar('select normalizar_texto(?)', [$entrada]);

    expect($resultado)->toBe($esperado);
})->with([
    'Nicolás Flores' => ['Nicolás Flores', 'nicolas flores'],
    'Zimapán con espacios' => ['  Zimapán  ', 'zimapan'],
    'Ñ y Ú en mayúsculas' => ['ÑANDÚ  Peña', 'nandu pena'],
    'tabulador y salto de línea en medio' => ["Ixmiquilpan\t\n Hgo.", 'ixmiquilpan hgo.'],
    'tabulador y salto de línea en los extremos' => ["\tZimapán\n", 'zimapan'],
    'NBSP al final' => ["Zimapán\u{00A0}", 'zimapan'],
    'NBSP al inicio y en medio' => ["\u{00A0}Los\u{00A0}Ñandúes\t", 'los nandues'],
    'solo blancos' => [" \t\u{00A0}\n", ''],
    'diéresis' => ['Güemes', 'guemes'],
    'nulo' => [null, null],
]);

it('calcula municipio_norm y grupo_norm de la pareja en la base', function () {
    $pareja = Pareja::factory()->create(['municipio' => 'Nicolás Flores', 'grupo' => 'Los Ñandúes de Zimapán']);

    $fila = DB::table('parejas')->where('id', $pareja->id)->first(['municipio_norm', 'grupo_norm']);

    expect($fila?->municipio_norm)->toBe('nicolas flores')
        ->and($fila?->grupo_norm)->toBe('los nandues de zimapan');
});

it('agrupa como iguales un grupo capturado con y sin blancos de sobra', function () {
    $concurso = Pareja::factory()->create(['grupo' => 'Los Ñandúes'])->concurso_id;
    Pareja::factory()->create(['concurso_id' => $concurso, 'grupo' => "Los Ñandúes\t"]);
    Pareja::factory()->create(['concurso_id' => $concurso, 'grupo' => "\u{00A0}los  ñandues\n"]);

    $grupos = DB::table('parejas')->where('concurso_id', $concurso)->distinct()->pluck('grupo_norm')->all();

    expect($grupos)->toBe(['los nandues']);
});

it('deja grupo_norm nulo si la pareja no tiene grupo', function () {
    $pareja = Pareja::factory()->create(['grupo' => null]);

    expect(DB::table('parejas')->where('id', $pareja->id)->value('grupo_norm'))->toBeNull();
});

it('calcula nombre_norm del integrante con los tres campos del nombre', function (?string $materno, string $esperado) {
    $integrante = Integrante::factory()->create([
        'nombres' => 'José Ángel',
        'apellido_paterno' => 'Núñez',
        'apellido_materno' => $materno,
    ]);

    expect(DB::table('integrantes')->where('id', $integrante->id)->value('nombre_norm'))->toBe($esperado);
})->with([
    'con apellido materno' => ['Peña', 'jose angel nunez pena'],
    'sin apellido materno' => [null, 'jose angel nunez'],
]);
