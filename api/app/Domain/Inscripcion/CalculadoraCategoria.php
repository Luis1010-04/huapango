<?php

declare(strict_types=1);

namespace App\Domain\Inscripcion;

use App\Enums\AvisoInscripcion;
use InvalidArgumentException;

/**
 * Regla de categoría de una pareja (docs/SRS.md RF-INS-06, RF-INS-07 y RF-INS-09; docs/API.md §4).
 * Pura: no lee la base ni usa Laravel. Las categorías y la diferencia máxima llegan del concurso.
 *
 * La regla del SRS: se calcula la categoría del promedio de las dos edades; si algún integrante
 * excede el límite de esa categoría, se toma la del integrante mayor. Aquí se calcula directamente
 * la categoría del mayor, que da siempre lo mismo: el promedio nunca supera la edad del mayor, así
 * que o el mayor cabe en la categoría del promedio (y es la misma) o la excede y se impone la suya.
 * Además resuelve el promedio que no cae en ningún rango (12 y 13 dan 12.5, entre Infantil y
 * Juvenil). Aun así se devuelven siempre el promedio y la diferencia, para la pantalla, y el aviso
 * categoria_del_mayor cuando la categoría del promedio es otra.
 *
 * Una edad que no cae en ninguna categoría (en 2027, menor de 6) rechaza la pareja.
 */
final class CalculadoraCategoria
{
    /**
     * @param  list<CategoriaPorEdad>  $categorias  las categorías activas del concurso, sin traslapes
     * @param  int  $diferenciaMaxima  años de diferencia a partir de los cuales hay aviso (concursos.diferencia_edad_maxima)
     * @param  string|null  $claveCategoriaMesa  la categoría de la mesa del capturador, para avisar si no coincide
     *
     * @throws InvalidArgumentException si no hay categorías
     */
    public static function calcular(
        int $edad1,
        int $edad2,
        array $categorias,
        int $diferenciaMaxima,
        ?string $claveCategoriaMesa = null,
    ): ResultadoCategoria {
        if ($categorias === []) {
            throw new InvalidArgumentException('El concurso no tiene categorías activas.');
        }

        $edades = [$edad1, $edad2];
        $promedio = ($edad1 + $edad2) / 2.0;
        $diferencia = abs($edad1 - $edad2);
        $deIntegrantes = [self::categoriaDe($edad1, $categorias), self::categoriaDe($edad2, $categorias)];
        $fueraDeRango = array_keys(array_filter($deIntegrantes, static fn (?CategoriaPorEdad $categoria): bool => $categoria === null));
        $categoriaMesa = $claveCategoriaMesa === null ? null : self::porClave($claveCategoriaMesa, $categorias);

        $categoria = $fueraDeRango === [] ? $deIntegrantes[$edad1 >= $edad2 ? 0 : 1] : null;

        return new ResultadoCategoria(
            edades: $edades,
            promedio: $promedio,
            diferencia: $diferencia,
            categoria: $categoria,
            categoriasDeIntegrantes: $deIntegrantes,
            integrantesFueraDeRango: $fueraDeRango,
            categoriaMesa: $categoriaMesa,
            avisos: $categoria === null ? [] : self::avisos($categoria, $promedio, $diferencia, $diferenciaMaxima, $categorias, $claveCategoriaMesa),
            edadMinima: min(array_map(static fn (CategoriaPorEdad $categoria): int => $categoria->edadMin, $categorias)),
        );
    }

    /**
     * @param  list<CategoriaPorEdad>  $categorias
     * @return list<Aviso>
     */
    private static function avisos(
        CategoriaPorEdad $categoria,
        float $promedio,
        int $diferencia,
        int $diferenciaMaxima,
        array $categorias,
        ?string $claveCategoriaMesa,
    ): array {
        $avisos = [];

        if (self::categoriaDe($promedio, $categorias)?->clave !== $categoria->clave) {
            $avisos[] = new Aviso(
                AvisoInscripcion::CategoriaDelMayor,
                "La pareja va en {$categoria->nombre}, la categoría del integrante mayor (el promedio de edad es ".self::anios($promedio).').',
            );
        }

        if ($diferencia > $diferenciaMaxima) {
            $avisos[] = new Aviso(
                AvisoInscripcion::DiferenciaEdad,
                "Los integrantes se llevan {$diferencia} años; la diferencia máxima es de {$diferenciaMaxima}.",
            );
        }

        $avisoDeMesa = self::avisoDeMesa($categoria, $claveCategoriaMesa);
        if ($avisoDeMesa !== null) {
            $avisos[] = $avisoDeMesa;
        }

        return $avisos;
    }

    /**
     * Aviso categoria_distinta_a_mesa (RF-INS-07) si la categoría de la pareja no es la de la mesa del
     * capturador. En la previsualización es la calculada; en el alta, la registrada (la que eligió el
     * capturador, si la cambió).
     *
     * @param  string|null  $claveCategoriaMesa  nula si no se indicó la mesa: no avisa
     */
    public static function avisoDeMesa(CategoriaPorEdad $categoria, ?string $claveCategoriaMesa): ?Aviso
    {
        if ($claveCategoriaMesa === null || $claveCategoriaMesa === $categoria->clave) {
            return null;
        }

        return new Aviso(
            AvisoInscripcion::CategoriaDistintaAMesa,
            "Esta pareja corresponde a {$categoria->nombre}, llévala a la mesa {$categoria->nombre}.",
        );
    }

    /**
     * @param  list<CategoriaPorEdad>  $categorias
     */
    private static function categoriaDe(int|float $edad, array $categorias): ?CategoriaPorEdad
    {
        foreach ($categorias as $categoria) {
            if ($categoria->admite($edad)) {
                return $categoria;
            }
        }

        return null;
    }

    /**
     * @param  list<CategoriaPorEdad>  $categorias
     */
    private static function porClave(string $clave, array $categorias): ?CategoriaPorEdad
    {
        foreach ($categorias as $categoria) {
            if ($categoria->clave === $clave) {
                return $categoria;
            }
        }

        return null;
    }

    /**
     * "17" o "12.5" (punto decimal, como se escribe en México).
     */
    private static function anios(float $edad): string
    {
        return fmod($edad, 1.0) === 0.0 ? (string) (int) $edad : number_format($edad, 1, '.', '');
    }
}
