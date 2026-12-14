<?php

use App\Rules\ListaEnJson;

/*
 * Regla ListaEnJson: el campo debe llegar en el JSON como lista ([...]), no como un objeto con claves
 * "0" y "1", que Laravel decodifica igual que una lista.
 */

/**
 * Mensajes con los que la regla rechaza $campo de $cuerpo; vacío si lo acepta.
 *
 * @return list<string>
 */
function rechazosDeLista(string $cuerpo, string $campo): array
{
    $mensajes = [];
    (new ListaEnJson($cuerpo, 'Debe ser una lista.'))->validate($campo, null, function (string $mensaje) use (&$mensajes): void {
        $mensajes[] = $mensaje;
    });

    return $mensajes;
}

it('rechaza el campo que llega como objeto con claves "0" y "1"', function () {
    expect(rechazosDeLista('{"integrantes": {"0": {"edad": 16}, "1": {"edad": 18}}}', 'integrantes'))->toBe(['Debe ser una lista.']);
});

it('acepta el campo que llega como lista', function () {
    expect(rechazosDeLista('{"integrantes": [{"edad": 16}, {"edad": 18}]}', 'integrantes'))->toBe([]);
});

it('deja a las otras reglas un cuerpo que no es JSON', function () {
    expect(rechazosDeLista('integrantes[0][edad]=16&integrantes[1][edad]=18', 'integrantes'))->toBe([]);
});
