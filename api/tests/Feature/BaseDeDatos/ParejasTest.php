<?php

use App\Enums\EstadoInscripcion;
use App\Enums\EstadoPareja;
use App\Enums\OrigenCategoria;
use App\Enums\OrigenRegistro;
use App\Models\Categoria;
use App\Models\Estilo;
use App\Models\Pareja;
use Illuminate\Support\Str;

/*
 * Invariantes de parejas (docs/DATABASE.md §7) que garantiza la base.
 */

it('rechaza una categoría puesta por el capturador sin observación', function (?string $observacion) {
    esperarRechazo('parejas_observacion_capturador_check', fn () => Pareja::factory()->create([
        'categoria_origen' => OrigenCategoria::Capturador,
        'categoria_observacion' => $observacion,
    ]));
})->with([
    'nula' => [null],
    'en blanco' => ['   '],
    'solo tabulador y salto de línea' => ["\t\n"],
]);

it('acepta una categoría puesta por el capturador con observación', function () {
    $pareja = Pareja::factory()->create([
        'categoria_origen' => OrigenCategoria::Capturador,
        'categoria_observacion' => 'Edad confirmada con el acta: corresponde a Adulto',
    ]);

    expect($pareja->fresh()?->categoria_origen)->toBe(OrigenCategoria::Capturador);
});

it('rechaza una categoría de sistema distinta de la calculada', function () {
    $pareja = Pareja::factory()->create();
    $otra = Categoria::factory()->create(['concurso_id' => $pareja->concurso_id]);

    esperarRechazo('parejas_categoria_sistema_check', fn () => $pareja->update(['categoria_id' => $otra->id]));
});

it('acepta una categoría distinta de la calculada si la cambió el capturador', function () {
    $pareja = Pareja::factory()->create();
    $otra = Categoria::factory()->create(['concurso_id' => $pareja->concurso_id]);

    $pareja->update([
        'categoria_id' => $otra->id,
        'categoria_origen' => OrigenCategoria::Capturador,
        'categoria_observacion' => 'Edad confirmada con el acta',
    ]);

    expect($pareja->fresh()?->categoria_id)->toBe($otra->id);
});

it('rechaza la misma clave de idempotencia dos veces para un capturador', function () {
    $clave = (string) Str::uuid();
    $pareja = Pareja::factory()->create(['idempotency_key' => $clave]);

    esperarRechazo('parejas_registrada_por_idempotency_key_unique', fn () => Pareja::factory()->create([
        'registrada_por' => $pareja->registrada_por,
        'idempotency_key' => $clave,
    ]));
});

it('acepta la misma clave de idempotencia en otro capturador', function () {
    $clave = (string) Str::uuid();
    Pareja::factory()->create(['idempotency_key' => $clave]);

    Pareja::factory()->create(['idempotency_key' => $clave]);

    expect(Pareja::query()->where('idempotency_key', $clave)->count())->toBe(2);
});

it('rechaza una pareja inactiva sin motivo', function () {
    esperarRechazo('parejas_inactiva_con_motivo_check', fn () => Pareja::factory()->inactiva()->create([
        'motivo_inactivacion' => null,
    ]));
});

it('rechaza una pareja registrada sin tarjeta', function () {
    esperarRechazo('parejas_registro_completo_check', fn () => Pareja::factory()->create(['tarjeta_id' => null]));
});

it('acepta una pareja pre-registrada sin tarjeta, folio, mesa ni categoría', function () {
    $pareja = Pareja::factory()->create([
        'estado_inscripcion' => EstadoInscripcion::Preregistrada,
        'origen_registro' => OrigenRegistro::Preregistro,
        'tarjeta_id' => null,
        'folio' => null,
        'mesa_id' => null,
        'categoria_id' => null,
        'categoria_calculada_id' => null,
        'registrada_por' => null,
    ]);

    expect($pareja->fresh()?->estado)->toBe(EstadoPareja::Activa);
});

it('rechaza una pareja pre-registrada con tarjeta (no consume número)', function () {
    esperarRechazo('parejas_preregistrada_sin_tarjeta_check', fn () => Pareja::factory()->create([
        'estado_inscripcion' => EstadoInscripcion::Preregistrada,
    ]));
});

it('rechaza un municipio en blanco', function (string $municipio) {
    esperarRechazo('parejas_municipio_check', fn () => Pareja::factory()->create(['municipio' => $municipio]));
})->with([
    'vacío' => [''],
    'espacios' => ['   '],
    'tabulador' => ["\t"],
    'salto de línea' => ["\n"],
    'NBSP' => ["\u{00A0}"],
]);

it('rechaza un estilo de otro concurso', function () {
    $estiloAjeno = Estilo::factory()->create();

    esperarRechazo('parejas_concurso_id_estilo_id_foreign', fn () => Pareja::factory()->create([
        'estilo_id' => $estiloAjeno->id,
    ]));
});

it('rechaza un folio repetido en el concurso', function () {
    $pareja = Pareja::factory()->create();

    esperarRechazo('parejas_concurso_id_folio_unique', fn () => Pareja::factory()->create([
        'concurso_id' => $pareja->concurso_id,
        'folio' => $pareja->folio,
    ]));
});
