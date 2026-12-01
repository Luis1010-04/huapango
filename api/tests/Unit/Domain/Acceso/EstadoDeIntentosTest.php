<?php

use App\Domain\Acceso\EstadoDeIntentos;
use Carbon\CarbonImmutable;

/*
 * Regla pura del contador de intentos fallidos y del bloqueo temporal.
 */

it('suma intentos sin bloquear antes del máximo', function () {
    $ahora = CarbonImmutable::parse('2027-02-05 10:00:00');

    $estado = (new EstadoDeIntentos(3))->conFallo($ahora, maxIntentos: 5, minutosDeBloqueo: 15);

    expect($estado->intentosFallidos)->toBe(4)
        ->and($estado->bloqueadoHasta)->toBeNull()
        ->and($estado->bloqueadoEn($ahora))->toBeFalse();
});

it('bloquea por los minutos indicados al llegar al máximo', function () {
    $ahora = CarbonImmutable::parse('2027-02-05 10:00:00');

    $estado = (new EstadoDeIntentos(4))->conFallo($ahora, maxIntentos: 5, minutosDeBloqueo: 15);

    expect($estado->intentosFallidos)->toBe(5)
        ->and($estado->bloqueadoHasta?->toDateTimeString())->toBe('2027-02-05 10:15:00')
        ->and($estado->bloqueadoEn($ahora))->toBeTrue();
});

it('deja de estar bloqueado justo al vencer el plazo', function () {
    $estado = new EstadoDeIntentos(5, CarbonImmutable::parse('2027-02-05 10:15:00'));

    expect($estado->bloqueadoEn(CarbonImmutable::parse('2027-02-05 10:14:59')))->toBeTrue()
        ->and($estado->bloqueadoEn(CarbonImmutable::parse('2027-02-05 10:15:00')))->toBeFalse();
});

it('cuenta desde uno el primer fallo después de un bloqueo vencido', function () {
    $estado = new EstadoDeIntentos(5, CarbonImmutable::parse('2027-02-05 10:15:00'));

    $despues = $estado->conFallo(CarbonImmutable::parse('2027-02-05 10:20:00'), maxIntentos: 5, minutosDeBloqueo: 15);

    expect($despues->intentosFallidos)->toBe(1)
        ->and($despues->bloqueadoHasta)->toBeNull();
});
