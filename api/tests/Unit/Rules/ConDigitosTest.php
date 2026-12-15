<?php

use App\Rules\ConDigitos;

/**
 * Mensajes con los que la regla rechaza $valor; vacío si lo acepta.
 *
 * @return list<string>
 */
function rechazosPorDigitos(mixed $valor): array
{
    $mensajes = [];
    (new ConDigitos(7, 'El teléfono'))->validate('campo', $valor, function (string $mensaje) use (&$mensajes): void {
        $mensajes[] = $mensaje;
    });

    return $mensajes;
}

it('cuenta los dígitos sin importar qué los separa', function (string $telefono, array $mensajes) {
    expect(rechazosPorDigitos($telefono))->toBe($mensajes);
})->with([
    'justo 7' => ['123 45-67', []],
    'con lada y paréntesis' => ['+52 (000) 123 4567', []],
    '6 dígitos' => ['123-456', ['El teléfono debe tener al menos 7 dígitos.']],
    'ninguno' => ['(+)', ['El teléfono debe tener al menos 7 dígitos.']],
]);

it('deja a las otras reglas los valores que no son texto', function (mixed $valor) {
    expect(rechazosPorDigitos($valor))->toBe([]);
})->with(['número' => [15], 'nulo' => [null]]);
