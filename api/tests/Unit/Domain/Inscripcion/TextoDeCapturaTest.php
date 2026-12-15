<?php

use App\Domain\Inscripcion\TextoDeCaptura;

/*
 * Normalización de los textos de la captura (docs/API.md §4): antes de validar, igual en el alta y en la
 * previsualización.
 */

it('deja un solo espacio entre palabras, ninguno en los extremos y el Unicode en NFC', function (string $texto, string $normalizado) {
    expect(TextoDeCaptura::deUnaLinea($texto))->toBe($normalizado);
})->with([
    'espacios múltiples y en los extremos' => ['  Ana   Sofía ', 'Ana Sofía'],
    'espacio que no se parte (NBSP)' => ["Huejutla\u{A0}de \u{A0}Reyes", 'Huejutla de Reyes'],
    'acentos descompuestos (NFD)' => ["Jose\u{301} Nun\u{303}ez", 'José Nuñez'],
    'ya normalizado' => ['Güemes Ñandú', 'Güemes Ñandú'],
    'solo espacios' => ["  \u{A0} ", ''],
]);

it('no quita los caracteres de control ni un texto que no es UTF-8, para que los rechace la validación', function (string $texto) {
    expect(TextoDeCaptura::deUnaLinea($texto))->toBe($texto);
})->with([
    'tabulador' => ["Jo\tsé"],
    'salto de línea' => ["Jo\nsé"],
    'espacio de ancho cero' => ["Jo\u{200B}sé"],
    'UTF-8 inválido' => ["Jos\xC3"],
]);

it('convierte CRLF y CR en un salto de línea sin tocar lo demás', function () {
    expect(TextoDeCaptura::deVariasLineas("uno\r\ndos\rtres\ncuatro\t  cinco"))->toBe("uno\ndos\ntres\ncuatro\t  cinco");
});

it('une el nombre completo sin hueco si falta el apellido materno', function (?string $apellidoMaterno, string $completo) {
    expect(TextoDeCaptura::nombreCompleto('Ana', 'López', $apellidoMaterno))->toBe($completo);
})->with([
    'con materno' => ['Ruiz', 'Ana López Ruiz'],
    'sin materno' => [null, 'Ana López'],
    'materno vacío' => ['', 'Ana López'],
]);
