<?php

declare(strict_types=1);

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * Exige al menos una letra, de cualquier alfabeto (\p{L}): "Ana" y "Ñ" pasan; "12" y "--" no. Los valores
 * que no son texto los deja a las otras reglas.
 */
final readonly class ConLetras implements ValidationRule
{
    /**
     * @param  string  $campo  El campo como se nombra en el mensaje, con su artículo ("el nombre").
     */
    public function __construct(private string $campo) {}

    /**
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && preg_match('/\p{L}/u', $value) === 0) {
            $fail("Escribe al menos una letra en {$this->campo}.");
        }
    }
}
