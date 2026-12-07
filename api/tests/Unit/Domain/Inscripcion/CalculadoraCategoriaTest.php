<?php

use App\Domain\Inscripcion\Aviso;
use App\Domain\Inscripcion\CalculadoraCategoria;
use App\Domain\Inscripcion\CategoriaPorEdad;
use App\Enums\AvisoInscripcion;

/*
 * Regla de categoría (docs/SRS.md RF-INS-06, RF-INS-07, RF-INS-09; AGENTS.md §10). Las categorías
 * son las de la convocatoria 2027 (Infantil 6–12, Juvenil 13–17, Adulto 18 en adelante), pero
 * llegan como datos: la última prueba usa otra configuración.
 */

/**
 * @return list<CategoriaPorEdad>
 */
function categorias2027(): array
{
    return [
        new CategoriaPorEdad('infantil', 'Infantil', 6, 12),
        new CategoriaPorEdad('juvenil', 'Juvenil', 13, 17),
        new CategoriaPorEdad('adulto', 'Adulto', 18, null),
    ];
}

/**
 * Códigos de los avisos, en orden.
 *
 * @param  list<Aviso>  $avisos
 * @return list<string>
 */
function codigosDeAvisos(array $avisos): array
{
    return array_map(fn (Aviso $aviso) => $aviso->codigo->value, $avisos);
}

it('da la categoría del integrante mayor, el promedio y la diferencia', function (int $edad1, int $edad2, string $categoria, float $promedio, int $diferencia, array $avisos) {
    $resultado = CalculadoraCategoria::calcular($edad1, $edad2, categorias2027(), diferenciaMaxima: 4);

    expect($resultado->categoria?->clave)->toBe($categoria)
        ->and($resultado->promedio)->toBe($promedio)
        ->and($resultado->diferencia)->toBe($diferencia)
        ->and(codigosDeAvisos($resultado->avisos))->toBe($avisos)
        ->and($resultado->rechazada())->toBeFalse()
        ->and($resultado->motivoRechazo())->toBeNull();
})->with([
    '16 y 18 (CA-02)' => [16, 18, 'adulto', 17.0, 2, ['categoria_del_mayor']],
    '12 y 13: promedio 12.5 entre Infantil y Juvenil' => [12, 13, 'juvenil', 12.5, 1, ['categoria_del_mayor']],
    '12 y 12' => [12, 12, 'infantil', 12.0, 0, []],
    '17 y 18' => [17, 18, 'adulto', 17.5, 1, ['categoria_del_mayor']],
    '6 y 6, la edad mínima' => [6, 6, 'infantil', 6.0, 0, []],
    '12 y 17: Juvenil con aviso de diferencia' => [12, 17, 'juvenil', 14.5, 5, ['diferencia_edad']],
    '13 y 13, el borde de Juvenil' => [13, 13, 'juvenil', 13.0, 0, []],
    '17 y 17, el tope de Juvenil' => [17, 17, 'juvenil', 17.0, 0, []],
    '18 y 18, el borde de Adulto' => [18, 18, 'adulto', 18.0, 0, []],
    '16 y 17: promedio 16.5' => [16, 17, 'juvenil', 16.5, 1, []],
    '13 y 17: diferencia de 4, sin aviso' => [13, 17, 'juvenil', 15.0, 4, []],
    '6 y 18: categoría del mayor y diferencia' => [6, 18, 'adulto', 12.0, 12, ['categoria_del_mayor', 'diferencia_edad']],
    '40 y 120: Adulto sin tope' => [40, 120, 'adulto', 80.0, 80, ['diferencia_edad']],
]);

it('da el mismo resultado sin importar el orden de las edades', function (int $mayor, int $menor) {
    $categorias = categorias2027();

    $ascendente = CalculadoraCategoria::calcular($menor, $mayor, $categorias, diferenciaMaxima: 4);
    $descendente = CalculadoraCategoria::calcular($mayor, $menor, $categorias, diferenciaMaxima: 4);

    expect($descendente->categoria)->toEqual($ascendente->categoria)
        ->and($descendente->promedio)->toBe($ascendente->promedio)
        ->and($descendente->diferencia)->toBe($ascendente->diferencia)
        ->and($descendente->avisos)->toEqual($ascendente->avisos);
})->with([
    '18 y 16' => [18, 16],
    '13 y 12' => [13, 12],
    '17 y 12' => [17, 12],
]);

it('rechaza la pareja si algún integrante es menor que la edad mínima', function (int $edad1, int $edad2, array $fueraDeRango) {
    $resultado = CalculadoraCategoria::calcular($edad1, $edad2, categorias2027(), diferenciaMaxima: 4);

    expect($resultado->rechazada())->toBeTrue()
        ->and($resultado->motivoRechazo())->toBe('edad_fuera_de_rango')
        ->and($resultado->categoria)->toBeNull()
        ->and($resultado->integrantesFueraDeRango)->toBe($fueraDeRango)
        ->and($resultado->avisos)->toBe([])
        ->and($resultado->edadMinima)->toBe(6)
        ->and($resultado->promedio)->toBe(($edad1 + $edad2) / 2.0);
})->with([
    '5 y 8' => [5, 8, [0]],
    '8 y 5' => [8, 5, [1]],
    '5 y 5' => [5, 5, [0, 1]],
    '0 y 30' => [0, 30, [0]],
]);

it('marca al integrante que queda fuera del rango de la categoría sugerida', function () {
    $resultado = CalculadoraCategoria::calcular(12, 17, categorias2027(), diferenciaMaxima: 4);

    expect($resultado->fueraDeCategoria(0))->toBeTrue()
        ->and($resultado->fueraDeCategoria(1))->toBeFalse()
        ->and($resultado->categoriasDeIntegrantes[0]?->clave)->toBe('infantil')
        ->and($resultado->categoriasDeIntegrantes[1]?->clave)->toBe('juvenil');
});

it('avisa si la categoría no es la de la mesa y dice a qué mesa llevarla (CA-02)', function () {
    $resultado = CalculadoraCategoria::calcular(16, 18, categorias2027(), diferenciaMaxima: 4, claveCategoriaMesa: 'juvenil');

    expect($resultado->coincideConMesa())->toBeFalse()
        ->and($resultado->categoriaMesa?->clave)->toBe('juvenil')
        ->and(collect($resultado->avisos)->map(fn (Aviso $aviso) => [$aviso->codigo, $aviso->mensaje])->all())->toBe([
            [AvisoInscripcion::CategoriaDelMayor, 'La pareja va en Adulto, la categoría del integrante mayor (el promedio de edad es 17).'],
            [AvisoInscripcion::CategoriaDistintaAMesa, 'Esta pareja corresponde a Adulto, llévala a la mesa Adulto.'],
        ]);
});

it('no avisa de la mesa si la categoría coincide con ella', function () {
    $resultado = CalculadoraCategoria::calcular(12, 17, categorias2027(), diferenciaMaxima: 4, claveCategoriaMesa: 'juvenil');

    expect($resultado->coincideConMesa())->toBeTrue()
        ->and(collect($resultado->avisos)->map(fn (Aviso $aviso) => [$aviso->codigo, $aviso->mensaje])->all())->toBe([
            [AvisoInscripcion::DiferenciaEdad, 'Los integrantes se llevan 5 años; la diferencia máxima es de 4.'],
        ]);
});

it('escribe el promedio con punto decimal en el aviso de la categoría del mayor', function () {
    $resultado = CalculadoraCategoria::calcular(12, 13, categorias2027(), diferenciaMaxima: 4);

    expect($resultado->avisos[0]->mensaje)
        ->toBe('La pareja va en Juvenil, la categoría del integrante mayor (el promedio de edad es 12.5).');
});

it('toma los rangos y la diferencia máxima que recibe, sin valores fijos en el código', function () {
    $categorias = [
        new CategoriaPorEdad('adultos', 'Adultos', 16, 59),
        new CategoriaPorEdad('pequenos', 'Pequeños', 3, 7),
        new CategoriaPorEdad('oro', 'Oro', 60, 90),
    ];

    $pequenos = CalculadoraCategoria::calcular(4, 5, $categorias, diferenciaMaxima: 0);
    $sinCategoria = CalculadoraCategoria::calcular(10, 12, $categorias, diferenciaMaxima: 0);
    $demasiadoMayor = CalculadoraCategoria::calcular(60, 95, $categorias, diferenciaMaxima: 40);

    expect($pequenos->categoria?->clave)->toBe('pequenos')
        ->and($pequenos->edadMinima)->toBe(3)
        ->and(codigosDeAvisos($pequenos->avisos))->toBe(['diferencia_edad'])
        ->and($sinCategoria->integrantesFueraDeRango)->toBe([0, 1])
        ->and($demasiadoMayor->integrantesFueraDeRango)->toBe([1]);
});

it('falla si el concurso no tiene categorías', function () {
    expect(fn () => CalculadoraCategoria::calcular(10, 12, [], diferenciaMaxima: 4))
        ->toThrow(InvalidArgumentException::class, 'El concurso no tiene categorías activas.');
});
