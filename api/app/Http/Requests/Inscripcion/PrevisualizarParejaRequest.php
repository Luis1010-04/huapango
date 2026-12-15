<?php

declare(strict_types=1);

namespace App\Http\Requests\Inscripcion;

use App\Domain\Inscripcion\TextoDeCaptura;

/**
 * Datos de la previsualización (docs/API.md §4.1): la misma forma que el alta, con la misma
 * normalización y las mismas reglas (DatosDeParejaRequest), pero solo la edad de cada integrante es
 * obligatoria: el capturador puede previsualizar a medio llenar el formulario.
 */
final class PrevisualizarParejaRequest extends DatosDeParejaRequest
{
    protected function exigeDatosCompletos(): bool
    {
        return false;
    }

    /**
     * El número de tarjeta, si vino.
     */
    public function numeroTarjeta(): ?int
    {
        $numero = $this->validated('numero_tarjeta');

        return is_int($numero) ? $numero : null;
    }

    /**
     * Las dos edades, en el orden en que llegaron.
     *
     * @return array{0: int, 1: int}
     */
    public function edades(): array
    {
        [$integrante1, $integrante2] = $this->integrantes();

        return [$integrante1['edad'], $integrante2['edad']];
    }

    /**
     * Los nombres completos de los dos integrantes, o nulo si a alguno le falta el nombre o el apellido
     * paterno (todavía no se pueden comparar).
     *
     * @return array{0: string, 1: string}|null
     */
    public function nombresCompletos(): ?array
    {
        $nombres = [];

        foreach ($this->integrantes() as $integrante) {
            if (! isset($integrante['nombres'], $integrante['apellido_paterno'])) {
                return null;
            }

            $nombres[] = TextoDeCaptura::nombreCompleto(
                $integrante['nombres'],
                $integrante['apellido_paterno'],
                $integrante['apellido_materno'] ?? null,
            );
        }

        return [$nombres[0], $nombres[1]];
    }

    /**
     * @return array{0: array{edad: int, nombres?: string|null, apellido_paterno?: string|null, apellido_materno?: string|null}, 1: array{edad: int, nombres?: string|null, apellido_paterno?: string|null, apellido_materno?: string|null}}
     */
    private function integrantes(): array
    {
        /** @var array{0: array{edad: int, nombres?: string|null, apellido_paterno?: string|null, apellido_materno?: string|null}, 1: array{edad: int, nombres?: string|null, apellido_paterno?: string|null, apellido_materno?: string|null}} $integrantes */
        $integrantes = $this->validated('integrantes');

        return $integrantes;
    }
}
