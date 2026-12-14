<?php

declare(strict_types=1);

namespace App\Http\Requests\Inscripcion;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Datos de la previsualización (docs/API.md §4): la misma forma que el alta, por ahora solo con la
 * edad de cada integrante; el alta (T7) agrega nombres, documentos, estilo y tarjeta. El permiso lo
 * exige la ruta (inscripciones.crear con la habilidad registro:escribir).
 */
final class PrevisualizarParejaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'integrantes' => ['required', 'array', 'list', 'size:2'],
            'integrantes.*' => ['required', 'array'],
            // Número entero (no texto) entre 0 y 120, como lo exige la base.
            'integrantes.*.edad' => ['required', 'integer:strict', 'between:0,120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'integrantes.required' => 'Faltan los integrantes de la pareja.',
            'integrantes.array' => 'Los integrantes deben ser una lista.',
            'integrantes.list' => 'Los integrantes deben ser una lista.',
            'integrantes.size' => 'La pareja debe tener exactamente 2 integrantes.',
            'integrantes.*.required' => 'Faltan los datos del integrante.',
            'integrantes.*.array' => 'Los datos del integrante deben ser un objeto.',
            'integrantes.*.edad.required' => 'Falta la edad del integrante.',
            'integrantes.*.edad.integer' => 'La edad debe ser un número entero de años.',
            'integrantes.*.edad.between' => 'La edad debe estar entre 0 y 120 años.',
        ];
    }

    /**
     * Las dos edades, en el orden en que llegaron.
     *
     * @return array{0: int, 1: int}
     */
    public function edades(): array
    {
        /** @var array{0: array{edad: int}, 1: array{edad: int}} $integrantes */
        $integrantes = $this->validated('integrantes');

        return [$integrantes[0]['edad'], $integrantes[1]['edad']];
    }
}
