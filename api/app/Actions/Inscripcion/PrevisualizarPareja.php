<?php

declare(strict_types=1);

namespace App\Actions\Inscripcion;

use App\Domain\Inscripcion\Aviso;
use App\Domain\Inscripcion\AvisoDeTarjeta;
use App\Domain\Inscripcion\CalculadoraCategoria;
use App\Domain\Inscripcion\CategoriaPorEdad;
use App\Domain\Inscripcion\ResultadoCategoria;
use App\Exceptions\Inscripcion\EdadFueraDeRango;
use App\Models\Categoria;
use App\Models\Concurso;
use App\Models\Tarjeta;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Previsualización del alta de una pareja (POST /parejas/previsualizacion): calcula la categoría,
 * el promedio, la diferencia y los avisos con las categorías del concurso de la mesa del
 * capturador. Solo lee: no guarda nada. Si recibe el número de tarjeta, solo avisa si no es del rango
 * de su mesa (tarjeta_fuera_de_rango); la tarjeta se valida en el alta.
 *
 * El alta (RegistrarPareja) usa contexto(), calcular() y avisoDeTarjeta() por separado para leer la
 * mesa, el concurso y las categorías una sola vez.
 */
final class PrevisualizarPareja
{
    /**
     * @throws AuthorizationException si el usuario no tiene mesa (solo el capturador registra parejas)
     * @throws EdadFueraDeRango si alguna edad no cae en ninguna categoría del concurso
     */
    public function handle(User $capturador, int $edad1, int $edad2, ?int $numeroTarjeta = null): ResultadoCategoria
    {
        $contexto = $this->contexto($capturador);
        $resultado = $this->calcular($contexto, $edad1, $edad2);

        if ($numeroTarjeta === null) {
            return $resultado;
        }

        // Un número que no existe no avisa: el alta lo rechaza con 422 tarjeta_inexistente.
        $tarjeta = Tarjeta::query()
            ->where('concurso_id', $contexto->concurso->id)
            ->where('numero', $numeroTarjeta)
            ->first();
        $aviso = $tarjeta === null ? null : $this->avisoDeTarjeta($contexto, $tarjeta);

        return $aviso === null ? $resultado : $resultado->conAviso($aviso);
    }

    /**
     * Aviso tarjeta_fuera_de_rango si la tarjeta no se repartió a la mesa del capturador. Compara con la
     * mesa del usuario autenticado (el contexto), nunca con datos del cuerpo.
     */
    public function avisoDeTarjeta(ContextoDeCaptura $contexto, Tarjeta $tarjeta): ?Aviso
    {
        return AvisoDeTarjeta::fueraDeRango(
            numero: $tarjeta->numero,
            mesaDeLaTarjeta: $tarjeta->mesa_id,
            mesaDelCapturador: $contexto->mesa->id,
            nombreMesa: $contexto->mesa->nombre,
            tarjetaDesde: $contexto->mesa->tarjeta_desde,
            tarjetaHasta: $contexto->mesa->tarjeta_hasta,
        );
    }

    /**
     * La mesa del capturador, su concurso y las categorías activas del concurso. Reusa la mesa si ya
     * está cargada en el usuario (la validación del alta la lee).
     *
     * @throws AuthorizationException si el usuario no tiene mesa (solo el capturador registra parejas)
     */
    public function contexto(User $capturador): ContextoDeCaptura
    {
        $mesa = $capturador->loadMissing('mesa.categoria')->mesa;

        if ($mesa === null) {
            throw new AuthorizationException('Solo el capturador de una mesa previsualiza parejas.');
        }

        $concurso = Concurso::query()->findOrFail($mesa->concurso_id);
        $categorias = Categoria::query()
            ->where('concurso_id', $concurso->id)
            ->where('activo', true)
            ->orderBy('orden')
            ->get()
            ->keyBy('clave');

        return new ContextoDeCaptura($mesa, $concurso, $categorias->toBase());
    }

    /**
     * @throws EdadFueraDeRango si alguna edad no cae en ninguna categoría del concurso
     */
    public function calcular(ContextoDeCaptura $contexto, int $edad1, int $edad2): ResultadoCategoria
    {
        $categorias = array_values($contexto->categorias
            ->map(static fn (Categoria $categoria): CategoriaPorEdad => new CategoriaPorEdad(
                $categoria->clave,
                $categoria->nombre,
                $categoria->edad_min,
                $categoria->edad_max,
            ))
            ->all());

        $resultado = CalculadoraCategoria::calcular(
            $edad1,
            $edad2,
            $categorias,
            $contexto->concurso->diferencia_edad_maxima,
            $contexto->mesa->categoria->clave,
        );

        if ($resultado->rechazada()) {
            throw EdadFueraDeRango::de($resultado);
        }

        return $resultado;
    }
}
