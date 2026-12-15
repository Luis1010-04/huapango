<?php

declare(strict_types=1);

namespace App\Domain\Inscripcion;

use App\Enums\AvisoInscripcion;

/**
 * Avisos del número de tarjeta (docs/SRS.md RF-INS-13 y RF-INS-14, docs/API.md §4). No bloquean:
 *
 * - tarjeta_fuera_de_rango: el número es libre pero no se repartió a la mesa del capturador (es del rango
 *   de otra mesa o de ninguna). Cualquier número libre vale, salvo los de la reserva central.
 * - tarjeta_de_reserva: el número es de la reserva central. Solo en la previsualización; el alta lo
 *   rechaza con el mismo código y el mismo mensaje (TarjetaNoDisponible).
 *
 * Pura: no lee la base ni usa Laravel.
 */
final class AvisoDeTarjeta
{
    public static function deReserva(int $numero): Aviso
    {
        return new Aviso(AvisoInscripcion::TarjetaDeReserva, self::mensajeDeReserva($numero));
    }

    public static function mensajeDeReserva(int $numero): string
    {
        return "La tarjeta {$numero} es de la reserva central; toma otra.";
    }

    /**
     * @param  int|null  $mesaDeLaTarjeta  tarjetas.mesa_id: la mesa a la que se repartió (nula: ninguna)
     * @param  int  $mesaDelCapturador  la mesa del usuario autenticado, nunca un dato del cuerpo
     * @return Aviso|null nulo si la tarjeta es de la mesa del capturador
     */
    public static function fueraDeRango(
        int $numero,
        ?int $mesaDeLaTarjeta,
        int $mesaDelCapturador,
        string $nombreMesa,
        int $tarjetaDesde,
        int $tarjetaHasta,
    ): ?Aviso {
        if ($mesaDeLaTarjeta === $mesaDelCapturador) {
            return null;
        }

        return new Aviso(
            AvisoInscripcion::TarjetaFueraDeRango,
            "La tarjeta {$numero} no es del rango de {$nombreMesa} ({$tarjetaDesde} a {$tarjetaHasta}); confirma el número.",
        );
    }
}
