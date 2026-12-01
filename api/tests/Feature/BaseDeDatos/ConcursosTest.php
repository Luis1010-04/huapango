<?php

use App\Models\Concurso;

/*
 * Reglas de la tabla concursos: valores de configuración válidos, la reserva central forma un
 * rango válido (o no existe) y solo puede haber un concurso activo a la vez.
 */

it('rechaza una configuración inválida', function (array $datos, string $restriccion) {
    esperarRechazo($restriccion, fn () => Concurso::factory()->create($datos));
})->with([
    'termina antes de empezar' => [['fecha_inicio' => '2027-02-06', 'fecha_fin' => '2027-02-05'], 'concursos_fechas_check'],
    'cuota negativa' => [['cuota_inscripcion' => '-0.01'], 'concursos_cuota_check'],
    'diferencia de edad negativa' => [['diferencia_edad_maxima' => -1], 'concursos_diferencia_edad_check'],
    'sin tarjetas' => [['total_tarjetas' => 0], 'concursos_total_tarjetas_check'],
]);

it('acepta un concurso de un solo día y sin cuota', function () {
    $concurso = Concurso::factory()->create([
        'fecha_inicio' => '2027-02-05',
        'fecha_fin' => '2027-02-05',
        'cuota_inscripcion' => '0.00',
    ]);

    expect($concurso->fresh()?->cuota_inscripcion)->toBe('0.00');
});

it('rechaza una reserva central incompleta o invertida', function (?int $desde, ?int $hasta) {
    esperarRechazo('concursos_reserva_check', fn () => Concurso::factory()->create([
        'reserva_desde' => $desde,
        'reserva_hasta' => $hasta,
    ]));
})->with([
    'solo desde' => [751, null],
    'solo hasta' => [null, 800],
    'invertida' => [800, 751],
    'desde cero' => [0, 50],
]);

it('acepta un concurso con reserva de un solo número o sin reserva', function (?int $desde, ?int $hasta) {
    $concurso = Concurso::factory()->create(['reserva_desde' => $desde, 'reserva_hasta' => $hasta]);

    expect($concurso->fresh()?->only('reserva_desde', 'reserva_hasta'))
        ->toBe(['reserva_desde' => $desde, 'reserva_hasta' => $hasta]);
})->with([
    'un solo número' => [800, 800],
    'sin reserva' => [null, null],
]);

it('rechaza un segundo concurso activo', function () {
    Concurso::factory()->create(['activo' => true]);

    esperarRechazo('concursos_un_solo_activo', fn () => Concurso::factory()->create(['activo' => true]));
});

it('rechaza activar un concurso si ya hay otro activo', function () {
    Concurso::factory()->create(['activo' => true]);
    $inactivo = Concurso::factory()->create();

    esperarRechazo('concursos_un_solo_activo', fn () => $inactivo->update(['activo' => true]));

    expect($inactivo->fresh()?->activo)->toBeFalse();
});

it('acepta varios concursos inactivos junto a uno activo', function () {
    Concurso::factory()->create(['activo' => true]);

    Concurso::factory()->count(2)->create();

    expect(Concurso::query()->where('activo', false)->count())->toBe(2);
});
