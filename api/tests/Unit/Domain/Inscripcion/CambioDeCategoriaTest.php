<?php

use App\Domain\Inscripcion\CambioDeCategoria;
use App\Domain\Inscripcion\CategoriaPorEdad;

/*
 * Cambio manual de categoría (docs/SRS.md RF-INS-08): el capturador solo puede subirla. Categorías de
 * la convocatoria 2027: Infantil 6–12, Juvenil 13–17, Adulto 18 en adelante.
 */

/**
 * @return array<string, CategoriaPorEdad>
 */
function categoriasParaCambio(): array
{
    return [
        'infantil' => new CategoriaPorEdad('infantil', 'Infantil', 6, 12),
        'juvenil' => new CategoriaPorEdad('juvenil', 'Juvenil', 13, 17),
        'adulto' => new CategoriaPorEdad('adulto', 'Adulto', 18, null),
    ];
}

it('baja si la categoría elegida es menor que la calculada', function (string $calculada, string $elegida) {
    $categorias = categoriasParaCambio();

    expect(CambioDeCategoria::baja($categorias[$calculada], $categorias[$elegida]))->toBeTrue();
})->with([
    'un nivel: de Juvenil a Infantil' => ['juvenil', 'infantil'],
    'un nivel: de Adulto a Juvenil' => ['adulto', 'juvenil'],
    'dos niveles: de Adulto a Infantil' => ['adulto', 'infantil'],
]);

it('no baja si la categoría elegida es superior o la misma', function (string $calculada, string $elegida) {
    $categorias = categoriasParaCambio();

    expect(CambioDeCategoria::baja($categorias[$calculada], $categorias[$elegida]))->toBeFalse();
})->with([
    'sube un nivel: de Infantil a Juvenil' => ['infantil', 'juvenil'],
    'sube dos niveles: de Infantil a Adulto' => ['infantil', 'adulto'],
    'la misma: Juvenil' => ['juvenil', 'juvenil'],
]);
