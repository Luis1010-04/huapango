<?php

use App\Enums\EstadoInscripcion;
use App\Enums\EstadoPareja;
use App\Enums\OrigenCategoria;
use App\Enums\OrigenRegistro;
use App\Models\Categoria;
use App\Models\Estilo;
use App\Models\Mesa;
use App\Models\Pareja;
use Illuminate\Support\Facades\DB;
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

it('rechaza una pareja inactiva sin fecha, usuario o motivo', function (array $faltante) {
    esperarRechazo('parejas_inactiva_con_motivo_check', fn () => Pareja::factory()->inactiva()->create($faltante));
})->with([
    'sin fecha' => [['inactivada_at' => null]],
    'sin usuario' => [['inactivada_por' => null]],
    'motivo nulo' => [['motivo_inactivacion' => null]],
    'motivo en blanco' => [['motivo_inactivacion' => '   ']],
    'motivo solo tabulador' => [['motivo_inactivacion' => "\t"]],
]);

/*
 * Desde "registrada", cada una de las 6 columnas es obligatoria. Las de categoría se prueban con
 * origen "capturador" para que no las rechace antes parejas_categoria_sistema_check.
 */
it('rechaza una pareja registrada a la que le falta un dato del registro', function (array $faltante) {
    $pareja = Pareja::factory()->create();

    esperarRechazo('parejas_registro_completo_check', fn () => DB::table('parejas')->where('id', $pareja->id)->update($faltante));
})->with([
    'tarjeta' => [['tarjeta_id' => null]],
    'folio' => [['folio' => null]],
    'mesa' => [['mesa_id' => null]],
    'categoría vigente' => [['categoria_id' => null, 'categoria_origen' => 'capturador', 'categoria_observacion' => 'Sin categoría']],
    'categoría calculada' => [['categoria_calculada_id' => null, 'categoria_origen' => 'capturador', 'categoria_observacion' => 'Sin categoría']],
    'capturador' => [['registrada_por' => null]],
]);

it('rechaza un valor fuera de catálogo', function (string $columna, string $restriccion) {
    $pareja = Pareja::factory()->create();

    esperarRechazo($restriccion, fn () => DB::table('parejas')->where('id', $pareja->id)->update([$columna => 'otro']));
})->with([
    'estado' => ['estado', 'parejas_estado_check'],
    'estado de inscripción' => ['estado_inscripcion', 'parejas_estado_inscripcion_check'],
    'origen del registro' => ['origen_registro', 'parejas_origen_registro_check'],
    'origen de la categoría' => ['categoria_origen', 'parejas_categoria_origen_check'],
]);

it('rechaza un promedio o una diferencia de edad negativos', function (array $edades) {
    esperarRechazo('parejas_edades_check', fn () => Pareja::factory()->create($edades));
})->with([
    'promedio' => [['promedio_edad' => '-1.00']],
    'diferencia' => [['diferencia_edad' => -1]],
]);

it('rechaza una categoría o una mesa de otro concurso', function (string $columna, string $restriccion) {
    $pareja = Pareja::factory()->create();
    $ajena = $columna === 'mesa_id' ? Mesa::factory()->create() : Categoria::factory()->create();
    $cambios = [$columna => $ajena->id];
    if ($columna !== 'mesa_id') {
        $cambios += ['categoria_origen' => OrigenCategoria::Capturador->value, 'categoria_observacion' => 'Cambio de prueba'];
    }

    esperarRechazo($restriccion, fn () => DB::table('parejas')->where('id', $pareja->id)->update($cambios));
})->with([
    'categoría vigente' => ['categoria_id', 'parejas_concurso_id_categoria_id_foreign'],
    'categoría calculada' => ['categoria_calculada_id', 'parejas_concurso_id_categoria_calculada_id_foreign'],
    'mesa' => ['mesa_id', 'parejas_concurso_id_mesa_id_foreign'],
]);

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
