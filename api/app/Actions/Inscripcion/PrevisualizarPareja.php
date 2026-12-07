<?php

declare(strict_types=1);

namespace App\Actions\Inscripcion;

use App\Domain\Inscripcion\CalculadoraCategoria;
use App\Domain\Inscripcion\CategoriaPorEdad;
use App\Domain\Inscripcion\ResultadoCategoria;
use App\Exceptions\Inscripcion\EdadFueraDeRango;
use App\Models\Categoria;
use App\Models\Concurso;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Previsualización del alta de una pareja (POST /parejas/previsualizacion): calcula la categoría,
 * el promedio, la diferencia y los avisos con las categorías del concurso de la mesa del
 * capturador. Solo lee: no guarda nada. La tarjeta se valida en el alta (T7).
 */
final class PrevisualizarPareja
{
    /**
     * @throws AuthorizationException si el usuario no tiene mesa (solo el capturador registra parejas)
     * @throws EdadFueraDeRango si alguna edad no cae en ninguna categoría del concurso
     */
    public function handle(User $capturador, int $edad1, int $edad2): ResultadoCategoria
    {
        $mesa = $capturador->mesa()->with('categoria')->first();

        if ($mesa === null) {
            throw new AuthorizationException('Solo el capturador de una mesa previsualiza parejas.');
        }

        $concurso = Concurso::query()->findOrFail($mesa->concurso_id);
        $categorias = array_values(Categoria::query()
            ->where('concurso_id', $concurso->id)
            ->where('activo', true)
            ->orderBy('orden')
            ->get()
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
            $concurso->diferencia_edad_maxima,
            $mesa->categoria->clave,
        );

        if ($resultado->rechazada()) {
            throw EdadFueraDeRango::de($resultado);
        }

        return $resultado;
    }
}
