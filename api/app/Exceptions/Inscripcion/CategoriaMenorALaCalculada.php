<?php

declare(strict_types=1);

namespace App\Exceptions\Inscripcion;

use App\Exceptions\ProblemaHttp;

/**
 * 422 categoria_menor_a_la_calculada (docs/API.md §4, regla 2; docs/SRS.md RF-INS-08): la categoría que
 * eligió el capturador es menor que la calculada. El capturador solo puede subirla; bajarla lo decide el
 * encargado del evento. `errores` nombra el campo categoria_manual.
 */
final class CategoriaMenorALaCalculada extends ProblemaHttp
{
    public static function de(string $calculada, string $elegida): self
    {
        return new self(
            422,
            'categoria_menor_a_la_calculada',
            'Categoría menor a la calculada',
            'El capturador solo puede subir la categoría; bajarla lo decide el encargado del evento. No se registró la pareja.',
            errores: ['categoria_manual' => ["No puedes bajar la categoría de {$calculada} a {$elegida}: solo se puede subir. Bajarla lo decide el encargado del evento."]],
        );
    }
}
