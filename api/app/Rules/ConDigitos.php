<?php

declare(strict_types=1);

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * Exige un mínimo de dígitos (0 a 9) sin importar qué los separa: para un teléfono de formato libre. Los
 * valores que no son texto los deja a las otras reglas.
 */
final readonly class ConDigitos implements ValidationRule
{
    /**
     * @param  string  $campo  El campo como empieza el mensaje, con su artículo ("El teléfono").
     */
    public function __construct(private int $minimo, private string $campo) {}

    /**
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && preg_match_all('/[0-9]/', $value) < $this->minimo) {
            $fail("{$this->campo} debe tener al menos {$this->minimo} dígitos.");
        }
    }
}
