<?php

declare(strict_types=1);

namespace App\Domain\Inscripcion;

/**
 * Cambio manual de la categoría de una pareja (docs/SRS.md RF-INS-08): el capturador solo puede subirla;
 * bajarla lo decide el encargado del evento. Las categorías se ordenan por su rango de edad (Infantil,
 * Juvenil, Adulto): como los rangos no se traslapan, la de menor edad mínima es la menor. Pura: no lee
 * la base ni usa Laravel.
 */
final class CambioDeCategoria
{
    /**
     * Si la categoría elegida es menor que la calculada. Subir o dejarla igual no es bajar.
     */
    public static function baja(CategoriaPorEdad $calculada, CategoriaPorEdad $elegida): bool
    {
        return $elegida->edadMin < $calculada->edadMin;
    }
}
