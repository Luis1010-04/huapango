<?php

declare(strict_types=1);

namespace App\Exceptions\Inscripcion;

use App\Domain\Inscripcion\ResultadoCategoria;
use App\Exceptions\ProblemaHttp;

/**
 * 422 edad_fuera_de_rango (docs/API.md §4, regla 1): la edad de algún integrante no cae en ninguna
 * categoría del concurso (en 2027, menor de 6 años). `errores` nombra a cada integrante que falla.
 */
final class EdadFueraDeRango extends ProblemaHttp
{
    /**
     * @param  array<string, list<string>>  $errores
     */
    public function __construct(array $errores)
    {
        parent::__construct(
            422,
            'edad_fuera_de_rango',
            'Edad fuera de rango',
            'La edad de algún integrante no corresponde a ninguna categoría del concurso.',
            errores: $errores,
        );
    }

    public static function de(ResultadoCategoria $resultado): self
    {
        $errores = [];

        foreach ($resultado->integrantesFueraDeRango as $integrante) {
            $edad = $resultado->edades[$integrante];
            $errores["integrantes.{$integrante}.edad"] = [$edad < $resultado->edadMinima
                ? "La edad mínima para inscribirse es de {$resultado->edadMinima} años."
                : "Con {$edad} años no corresponde a ninguna categoría del concurso."];
        }

        return new self($errores);
    }
}
