<?php

declare(strict_types=1);

namespace App\Domain\Inscripcion;

use Normalizer;

/**
 * Forma en que se guardan los textos que teclea el capturador (docs/API.md §4, "Normalización"). La
 * usan igual el alta y la previsualización, antes de validar. Pura: no lee la base ni usa Laravel.
 *
 * No quita los caracteres de control ni los invisibles: esos los rechaza SinCaracteresDeControl.
 */
final class TextoDeCaptura
{
    /**
     * Nombres, apellidos, municipio y grupo: Unicode en forma NFC (una "é" es un solo carácter, no una
     * "e" y su acento), cada racha de espacios convertida en uno y sin espacios en los extremos.
     *
     * "Espacio" es cualquier separador de Unicode (\p{Z}), también el que no se parte (NBSP). Un texto
     * que no es UTF-8 válido se devuelve igual, para que lo rechace la validación.
     */
    public static function deUnaLinea(string $texto): string
    {
        $nfc = Normalizer::normalize($texto, Normalizer::FORM_C);

        if (! is_string($nfc)) {
            return $texto;
        }

        return trim((string) preg_replace('/\p{Z}+/u', ' ', $nfc), ' ');
    }

    /**
     * Observaciones: los saltos de línea de Windows (CRLF) y los retornos de carro sueltos (CR) quedan
     * como \n. Lo demás no cambia.
     */
    public static function deVariasLineas(string $texto): string
    {
        return str_replace(["\r\n", "\r"], "\n", $texto);
    }

    /**
     * Nombre completo de un integrante: nombres, apellido paterno y apellido materno (opcional), sin
     * hueco si falta alguno.
     */
    public static function nombreCompleto(string $nombres, string $apellidoPaterno, ?string $apellidoMaterno): string
    {
        return implode(' ', array_filter(
            [$nombres, $apellidoPaterno, $apellidoMaterno],
            static fn (?string $parte): bool => $parte !== null && $parte !== '',
        ));
    }
}
