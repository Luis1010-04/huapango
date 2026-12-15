<?php

use App\Rules\ConLetras;

/**
 * Mensajes con los que la regla rechaza $valor; vacío si lo acepta.
 *
 * @return list<string>
 */
function rechazosPorLetras(mixed $valor): array
{
    $mensajes = [];
    (new ConLetras('el nombre'))->validate('campo', $valor, function (string $mensaje) use (&$mensajes): void {
        $mensajes[] = $mensaje;
    });

    return $mensajes;
}

it('acepta un texto con al menos una letra', function (string $texto) {
    expect(rechazosPorLetras($texto))->toBe([]);
})->with([
    'una sola letra' => ['Ñ'],
    'con números' => ['3 Potrillos'],
]);

it('rechaza un texto sin letras', function (string $texto) {
    expect(rechazosPorLetras($texto))->toBe(['Escribe al menos una letra en el nombre.']);
})->with([
    'números' => ['123'],
    'signos' => ["--'."],
    'un acento suelto' => ['´'],
]);

it('deja a las otras reglas los valores que no son texto', function (mixed $valor) {
    expect(rechazosPorLetras($valor))->toBe([]);
})->with(['número' => [15], 'nulo' => [null], 'arreglo' => [['1']]]);
