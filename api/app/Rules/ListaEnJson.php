<?php

declare(strict_types=1);

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;
use stdClass;

/**
 * Exige que el campo llegue en el JSON como lista ([...]) y no como objeto ({"0": ..., "1": ...}).
 * Laravel decodifica el cuerpo con arreglos asociativos, y así los dos quedan iguales: la regla list
 * no los distingue. Esta lee el cuerpo original de la petición. Si el cuerpo no es JSON (o el campo no
 * viene en él), no hay objeto que rechazar y lo deja a las otras reglas.
 */
final readonly class ListaEnJson implements ValidationRule
{
    /**
     * @param  string  $cuerpo  El cuerpo original de la petición ($request->getContent()).
     * @param  string  $mensaje  El mensaje si el campo llegó como objeto.
     */
    public function __construct(private string $cuerpo, private string $mensaje) {}

    /**
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (data_get(json_decode($this->cuerpo), $attribute) instanceof stdClass) {
            $fail($this->mensaje);
        }
    }
}
