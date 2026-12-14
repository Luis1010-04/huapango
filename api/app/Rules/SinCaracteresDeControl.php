<?php

declare(strict_types=1);

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * Rechaza los caracteres Unicode de control (categoría Cc) y de formato (Cf) en un texto: el byte nulo,
 * BEL, los separadores U+001C a U+001F, el guion suave (U+00AD), los de ancho cero (U+200B, U+200D) y los
 * de dirección (U+202E), entre otros. No se ven, pero cambian el texto: PostgreSQL cuenta U+001C a U+001F
 * como blancos (un nombre hecho de ellos rompía el CHECK y daba 500), el driver corta el texto en el byte
 * nulo y un nombre con un invisible no coincidía con el mismo nombre escrito sin él.
 *
 * Con $multilinea (observaciones) se permiten el salto de línea y el tabulador; el resto se rechaza.
 * Un texto que no es UTF-8 válido también se rechaza. Los valores que no son texto los deja a las otras
 * reglas.
 */
final readonly class SinCaracteresDeControl implements ValidationRule
{
    /**
     * @param  string  $campo  El campo como se nombra en el mensaje, con su artículo ("el nombre").
     */
    public function __construct(private string $campo, private bool $multilinea = false) {}

    /**
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            return;
        }

        $patron = $this->multilinea ? '/(?![\t\n])[\p{Cc}\p{Cf}]/u' : '/[\p{Cc}\p{Cf}]/u';

        // preg_match da false (no 0) si el texto no es UTF-8 válido.
        if (preg_match($patron, $value) === 0) {
            return;
        }

        $fail($this->multilinea
            ? "Hay caracteres invisibles o de control en {$this->campo}; solo se permiten saltos de línea y tabuladores."
            : "Hay caracteres invisibles o de control en {$this->campo} (como tabuladores, saltos de línea o espacios de ancho cero); quítalos.");
    }
}
