<?php

use App\Rules\SinCaracteresDeControl;

/*
 * Regla SinCaracteresDeControl: rechaza los caracteres Unicode de control (Cc) y de formato (Cf). En
 * modo multilínea (observaciones) permite el salto de línea y el tabulador.
 */

const MENSAJE_EN_EL_NOMBRE = 'Hay caracteres invisibles o de control en el nombre (como tabuladores, saltos de línea o espacios de ancho cero); quítalos.';
const MENSAJE_EN_LAS_OBSERVACIONES = 'Hay caracteres invisibles o de control en las observaciones; solo se permiten saltos de línea y tabuladores.';

/**
 * Mensajes con los que la regla rechaza $valor; vacío si lo acepta.
 *
 * @return list<string>
 */
function rechazosDe(SinCaracteresDeControl $regla, mixed $valor): array
{
    $mensajes = [];
    $regla->validate('campo', $valor, function (string $mensaje) use (&$mensajes): void {
        $mensajes[] = $mensaje;
    });

    return $mensajes;
}

it('acepta un texto con acentos, eñe, diéresis, apóstrofo, guion y espacios', function (string $texto) {
    expect(rechazosDe(new SinCaracteresDeControl('el nombre'), $texto))->toBe([]);
})->with([
    'acentos y eñe' => ['María José Núñez'],
    'diéresis' => ['Güemes'],
    'apóstrofo y guion' => ["O'Brien-Ávila"],
]);

it('rechaza un texto con un carácter de control o de formato', function (string $texto) {
    expect(rechazosDe(new SinCaracteresDeControl('el nombre'), $texto))->toBe([MENSAJE_EN_EL_NOMBRE]);
})->with([
    'byte nulo' => ["Jo\0sé"],
    'BEL' => ["Jo\x07sé"],
    'separador U+001C' => ["Jo\u{1C}sé"],
    'separador U+001F' => ["Jo\u{1F}sé"],
    'tabulador' => ["Jo\tsé"],
    'salto de línea' => ["Jo\nsé"],
    'retorno de carro' => ["Jo\rsé"],
    'DEL' => ["Jo\x7Fsé"],
    'siguiente línea U+0085' => ["Jo\u{85}sé"],
    'guion suave U+00AD' => ["Jo\u{AD}sé"],
    'espacio de ancho cero U+200B' => ["Jo\u{200B}sé"],
    'unión de ancho cero U+200D' => ["Jo\u{200D}sé"],
    'cambio de dirección U+202E' => ["Jo\u{202E}sé"],
    'unión de palabras U+2060' => ["Jo\u{2060}sé"],
    'marca de orden de bytes U+FEFF' => ["Jo\u{FEFF}sé"],
]);

it('rechaza un texto que no es UTF-8 válido', function () {
    expect(rechazosDe(new SinCaracteresDeControl('el nombre'), "Jos\xC3"))->toBe([MENSAJE_EN_EL_NOMBRE]);
});

it('deja a las otras reglas los valores que no son texto', function (mixed $valor) {
    expect(rechazosDe(new SinCaracteresDeControl('el nombre'), $valor))->toBe([]);
})->with([
    'número' => [15],
    'nulo' => [null],
    'arreglo' => [["Jo\0sé"]],
]);

it('acepta saltos de línea y tabuladores en multilínea', function () {
    $regla = new SinCaracteresDeControl('las observaciones', multilinea: true);

    expect(rechazosDe($regla, "Pagó en efectivo.\nFalta la hoja:\tla trae mañana."))->toBe([]);
});

it('rechaza en multilínea los demás caracteres de control o de formato', function (string $texto) {
    $regla = new SinCaracteresDeControl('las observaciones', multilinea: true);

    expect(rechazosDe($regla, $texto))->toBe([MENSAJE_EN_LAS_OBSERVACIONES]);
})->with([
    'retorno de carro' => ["Pagó en efectivo.\r\nFalta la hoja."],
    'byte nulo' => ["Pagó\0 en efectivo."],
    'separador U+001C' => ["Pagó\u{1C} en efectivo."],
    'espacio de ancho cero U+200B' => ["Pa\u{200B}gó en efectivo."],
]);
