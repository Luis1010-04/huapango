<?php

declare(strict_types=1);

namespace App\Exceptions\Inscripcion;

use App\Exceptions\ProblemaHttp;
use App\Models\Mesa;

/**
 * 422 del número de tarjeta en el alta (docs/API.md §4, regla 3): tarjeta_inexistente si el número no
 * existe en el concurso, tarjeta_fuera_de_rango si no es de la mesa del capturador (de otra mesa o de la
 * reserva central) y tarjeta_ocupada si ya la tiene una pareja activa. `errores` nombra el campo.
 */
final class TarjetaNoDisponible extends ProblemaHttp
{
    public static function inexistente(int $numero): self
    {
        return new self(
            422,
            'tarjeta_inexistente',
            'Tarjeta inexistente',
            'El número de tarjeta no existe en el concurso.',
            errores: ['numero_tarjeta' => ["La tarjeta {$numero} no existe en el concurso."]],
        );
    }

    public static function fueraDeRango(int $numero, Mesa $mesa): self
    {
        return new self(
            422,
            'tarjeta_fuera_de_rango',
            'Tarjeta fuera de rango',
            'El número de tarjeta no le corresponde a tu mesa. No se registró la pareja.',
            errores: ['numero_tarjeta' => ["La tarjeta {$numero} no es de {$mesa->nombre}: usa un número del {$mesa->tarjeta_desde} al {$mesa->tarjeta_hasta}."]],
        );
    }

    public static function ocupada(int $numero): self
    {
        return new self(
            422,
            'tarjeta_ocupada',
            'Tarjeta ocupada',
            'El número de tarjeta ya está asignado a otra pareja.',
            errores: ['numero_tarjeta' => ["La tarjeta {$numero} ya está asignada a otra pareja; toma otra."]],
        );
    }
}
