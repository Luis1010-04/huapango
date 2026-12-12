<?php

declare(strict_types=1);

namespace App\Domain\Inscripcion;

use App\Enums\AvisoInscripcion;

/**
 * Aviso tarjeta_fuera_de_rango (docs/SRS.md RF-INS-13, docs/API.md §4): el número es libre pero no se
 * repartió a la mesa del capturador (es del rango de otra mesa o de ninguna). No bloquea: cualquier
 * número libre vale, salvo los de la reserva central. Pura: no lee la base ni usa Laravel.
 */
final class AvisoDeTarjeta
{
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
