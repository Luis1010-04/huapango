<?php

declare(strict_types=1);

namespace App\Actions\Inscripcion;

use App\Domain\Inscripcion\Aviso;
use App\Domain\Inscripcion\AvisoDeTarjeta;
use App\Domain\Inscripcion\CalculadoraCategoria;
use App\Domain\Inscripcion\CategoriaPorEdad;
use App\Domain\Inscripcion\ResultadoCategoria;
use App\Enums\AvisoInscripcion;
use App\Exceptions\Inscripcion\EdadFueraDeRango;
use App\Models\Categoria;
use App\Models\Concurso;
use App\Models\Tarjeta;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

/**
 * Previsualización del alta de una pareja (POST /parejas/previsualizacion): calcula la categoría,
 * el promedio, la diferencia y los avisos con las categorías del concurso de la mesa del
 * capturador. Solo lee: no guarda nada. Si recibe el número de tarjeta, avisa si es de la reserva
 * central (tarjeta_de_reserva) o si no es del rango de su mesa (tarjeta_fuera_de_rango); la tarjeta se
 * valida en el alta. Si recibe los nombres completos, avisa si los dos integrantes se llaman igual.
 *
 * El alta (RegistrarPareja) usa contexto(), calcular(), avisoDeTarjeta() y
 * avisoDeIntegrantesRepetidos() por separado para leer la mesa, el concurso y las categorías una sola
 * vez.
 */
final class PrevisualizarPareja
{
    /**
     * @param  array{0: string, 1: string}|null  $nombresCompletos  los de los dos integrantes; nulo si aún falta alguno
     *
     * @throws AuthorizationException si el usuario no tiene mesa (solo el capturador registra parejas)
     * @throws EdadFueraDeRango si alguna edad no cae en ninguna categoría del concurso
     */
    public function handle(User $capturador, int $edad1, int $edad2, ?int $numeroTarjeta = null, ?array $nombresCompletos = null): ResultadoCategoria
    {
        $contexto = $this->contexto($capturador);
        $resultado = $this->calcular($contexto, $edad1, $edad2);

        $avisos = array_filter([
            $numeroTarjeta === null ? null : $this->avisoDelNumero($contexto, $numeroTarjeta),
            $nombresCompletos === null ? null : $this->avisoDeIntegrantesRepetidos(...$nombresCompletos),
        ]);

        foreach ($avisos as $aviso) {
            $resultado = $resultado->conAviso($aviso);
        }

        return $resultado;
    }

    /**
     * Aviso de la tarjeta de ese número. Uno que no existe no avisa: el alta lo rechaza con 422
     * tarjeta_inexistente.
     */
    private function avisoDelNumero(ContextoDeCaptura $contexto, int $numero): ?Aviso
    {
        $tarjeta = Tarjeta::query()
            ->where('concurso_id', $contexto->concurso->id)
            ->where('numero', $numero)
            ->first();

        return $tarjeta === null ? null : $this->avisoDeTarjeta($contexto, $tarjeta);
    }

    /**
     * Aviso tarjeta_de_reserva si el número cae en la reserva central del concurso (en el alta no llega
     * aquí: la rechaza antes) o tarjeta_fuera_de_rango si la tarjeta no se repartió a la mesa del
     * capturador. Compara con la mesa del usuario autenticado (el contexto), nunca con datos del cuerpo.
     */
    public function avisoDeTarjeta(ContextoDeCaptura $contexto, Tarjeta $tarjeta): ?Aviso
    {
        if ($contexto->concurso->esDeReserva($tarjeta->numero)) {
            return AvisoDeTarjeta::deReserva($tarjeta->numero);
        }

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
     * Aviso integrantes_repetidos si los dos integrantes tienen el mismo nombre completo, sin distinguir
     * acentos ni mayúsculas. Compara con normalizar_texto() de la base, la misma función que calcula
     * integrantes.nombre_norm: así "igual" significa lo mismo aquí y en nombre_duplicado.
     */
    public function avisoDeIntegrantesRepetidos(string $nombreCompleto1, string $nombreCompleto2): ?Aviso
    {
        $iguales = DB::scalar('SELECT public.normalizar_texto(?) = public.normalizar_texto(?)', [$nombreCompleto1, $nombreCompleto2]);

        return $iguales !== true ? null : new Aviso(
            AvisoInscripcion::IntegrantesRepetidos,
            "Los dos integrantes se llaman igual ({$nombreCompleto1}); revisa que no sea la misma persona.",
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
