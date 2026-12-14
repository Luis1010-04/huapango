<?php

declare(strict_types=1);

namespace App\Http\Requests\Inscripcion;

use App\Rules\ListaEnJson;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Datos de la previsualización (docs/API.md §4.1): la misma forma que el alta, por ahora con la edad
 * de cada integrante y, opcional, el número de tarjeta (solo para el aviso tarjeta_fuera_de_rango). El
 * permiso lo exige la ruta (inscripciones.crear con la habilidad registro:escribir).
 */
final class PrevisualizarParejaRequest extends FormRequest
{
    /** El mayor número que cabe en tarjetas.numero (integer), como en el alta. */
    private const NUMERO_TARJETA_MAXIMO = 2_147_483_647;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string|ValidationRule>>
     */
    public function rules(): array
    {
        return [
            'integrantes' => ['required', 'array', 'list', new ListaEnJson($this->getContent(), 'Los integrantes deben ser una lista.'), 'size:2'],
            'integrantes.*' => ['required', 'array'],
            // Número entero (no texto) entre 0 y 120, como lo exige la base.
            'integrantes.*.edad' => ['required', 'integer:strict', 'between:0,120'],
            'numero_tarjeta' => ['nullable', 'integer:strict', 'min:1', 'max:'.self::NUMERO_TARJETA_MAXIMO],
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
            'numero_tarjeta.integer' => 'El número de tarjeta debe ser un número entero.',
            'numero_tarjeta.min' => 'El número de tarjeta debe ser mayor que 0.',
            'numero_tarjeta.max' => 'El número de tarjeta no existe en el concurso.',
        ];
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
        /** @var array{0: array{edad: int}, 1: array{edad: int}} $integrantes */
        $integrantes = $this->validated('integrantes');

        return [$integrantes[0]['edad'], $integrantes[1]['edad']];
    }
}
