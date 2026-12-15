<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Avisos de la inscripción: no bloquean, viajan en el arreglo `avisos` de la respuesta
 * (docs/API.md §4, "Avisos posibles"). El valor es el `codigo` estable que ve el cliente.
 */
enum AvisoInscripcion: string
{
    /** La categoría se tomó del integrante mayor: el promedio cae en otra (RF-INS-06). */
    case CategoriaDelMayor = 'categoria_del_mayor';

    /** La diferencia de edad supera concursos.diferencia_edad_maxima (RF-INS-09). */
    case DiferenciaEdad = 'diferencia_edad';

    /** La categoría calculada no es la de la mesa del capturador (RF-INS-07). */
    case CategoriaDistintaAMesa = 'categoria_distinta_a_mesa';

    /** Otro integrante de una pareja activa del concurso se llama igual, en cualquier mesa (RF-INS-12). */
    case NombreDuplicado = 'nombre_duplicado';

    /** La tarjeta no se repartió a la mesa del capturador: es del rango de otra mesa o de ninguna (RF-INS-13). */
    case TarjetaFueraDeRango = 'tarjeta_fuera_de_rango';

    /**
     * La tarjeta es de la reserva central (RF-INS-14). Solo en la previsualización: el alta no avisa, la
     * rechaza con 422 y el mismo código.
     */
    case TarjetaDeReserva = 'tarjeta_de_reserva';

    /** Los dos integrantes de la pareja tienen el mismo nombre completo (RF-INS-12). */
    case IntegrantesRepetidos = 'integrantes_repetidos';
}
