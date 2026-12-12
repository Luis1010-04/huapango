<?php

use App\Domain\Inscripcion\Aviso;
use App\Domain\Inscripcion\AvisoDeTarjeta;
use App\Enums\AvisoInscripcion;

/*
 * Aviso tarjeta_fuera_de_rango (docs/SRS.md RF-INS-13): compara la mesa a la que se repartió la tarjeta
 * con la del capturador. La mesa del capturador es la 2, "Mesa Juvenil", con el rango 251 a 500.
 */

it('no avisa si la tarjeta es de la mesa del capturador', function () {
    $aviso = AvisoDeTarjeta::fueraDeRango(251, mesaDeLaTarjeta: 2, mesaDelCapturador: 2, nombreMesa: 'Mesa Juvenil', tarjetaDesde: 251, tarjetaHasta: 500);

    expect($aviso)->toBeNull();
});

it('avisa con el rango de su mesa si la tarjeta no es de ella', function (?int $mesaDeLaTarjeta) {
    $aviso = AvisoDeTarjeta::fueraDeRango(10, $mesaDeLaTarjeta, mesaDelCapturador: 2, nombreMesa: 'Mesa Juvenil', tarjetaDesde: 251, tarjetaHasta: 500);

    expect($aviso)->toEqual(new Aviso(
        AvisoInscripcion::TarjetaFueraDeRango,
        'La tarjeta 10 no es del rango de Mesa Juvenil (251 a 500); confirma el número.',
    ));
})->with([
    'de otra mesa' => [1],
    'de ninguna mesa' => [null],
]);
