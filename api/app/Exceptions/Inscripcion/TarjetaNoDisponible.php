<?php

declare(strict_types=1);

namespace App\Exceptions\Inscripcion;

use App\Domain\Inscripcion\AvisoDeTarjeta;
use App\Exceptions\ProblemaHttp;

/**
 * 422 del número de tarjeta en el alta (docs/API.md §4, regla 3): tarjeta_inexistente si el número no
 * existe en el concurso, tarjeta_de_reserva si es de la reserva central (solo la asigna el encargado del
 * evento) y tarjeta_ocupada si ya la tiene una pareja activa. `errores` nombra el campo.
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

    public static function deReserva(int $numero): self
    {
        return new self(
            422,
            'tarjeta_de_reserva',
            'Tarjeta de la reserva central',
            'Los números de la reserva central solo los asigna el encargado del evento. No se registró la pareja.',
            errores: ['numero_tarjeta' => [AvisoDeTarjeta::mensajeDeReserva($numero)]],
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
