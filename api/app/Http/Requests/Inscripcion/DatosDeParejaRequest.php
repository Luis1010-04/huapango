<?php

declare(strict_types=1);

namespace App\Http\Requests\Inscripcion;

use App\Domain\Inscripcion\TextoDeCaptura;
use App\Models\User;
use App\Rules\ConDigitos;
use App\Rules\ConLetras;
use App\Rules\ListaEnJson;
use App\Rules\SinCaracteresDeControl;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Lo que comparten el alta (RegistrarParejaRequest) y la previsualización (PrevisualizarParejaRequest):
 * la misma normalización, las mismas reglas y los mismos mensajes (docs/API.md §4). Solo cambia qué
 * campos son obligatorios: el alta los exige completos; la previsualización valida los que vengan.
 *
 * El estilo y la categoría manual se validan contra el concurso de la mesa del capturador. El permiso lo
 * exige la ruta (inscripciones.crear con la habilidad registro:escribir).
 */
abstract class DatosDeParejaRequest extends FormRequest
{
    /** El mayor número que cabe en tarjetas.numero (integer); más allá, la consulta fallaría. */
    private const NUMERO_TARJETA_MAXIMO = 2_147_483_647;

    private const DIGITOS_MINIMOS_DEL_TELEFONO = 7;

    private const DOCUMENTOS = ['acta', 'curp', 'ine', 'foto', 'hoja_preregistro'];

    /** Textos de una línea que se normalizan con TextoDeCaptura::deUnaLinea(). */
    private const TEXTOS_DE_LA_PAREJA = ['municipio', 'grupo'];

    private const TEXTOS_DEL_INTEGRANTE = ['nombres', 'apellido_paterno', 'apellido_materno'];

    /**
     * Si estilo, nombres, apellido paterno, municipio y número de tarjeta son obligatorios.
     */
    abstract protected function exigeDatosCompletos(): bool;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * Normaliza los textos antes de validarlos, así las reglas, lo que se guarda y la comparación de la
     * Idempotency-Key ven lo mismo. Lo que no es texto se deja igual, para que lo rechacen las reglas.
     */
    protected function prepareForValidation(): void
    {
        $datos = [];

        foreach (self::TEXTOS_DE_LA_PAREJA as $campo) {
            if (is_string($texto = $this->input($campo))) {
                $datos[$campo] = self::deUnaLinea($texto);
            }
        }

        if (is_string($estilo = $this->input('estilo'))) {
            $datos['estilo'] = Str::lower($estilo);
        }

        if (is_string($observaciones = $this->input('observaciones'))) {
            $datos['observaciones'] = TextoDeCaptura::deVariasLineas($observaciones);
        }

        if (is_array($integrantes = $this->input('integrantes'))) {
            $datos['integrantes'] = array_map(self::integranteNormalizado(...), $integrantes);
        }

        $this->merge($datos);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $usuario = $this->user();
        $concursoId = $usuario instanceof User ? $usuario->mesa?->concurso_id : null;
        $presencia = $this->exigeDatosCompletos() ? 'required' : 'nullable';

        return [
            'estilo' => [$presencia, 'string', Rule::exists('estilos', 'clave')->where('concurso_id', $concursoId)->where('activo', true)],
            'integrantes' => ['required', 'array', 'list', new ListaEnJson($this->getContent(), 'Los integrantes deben ser una lista.'), 'size:2'],
            'integrantes.*' => ['required', 'array'],
            'integrantes.*.nombres' => [$presencia, 'string', new SinCaracteresDeControl('el nombre'), new ConLetras('el nombre'), 'max:100'],
            'integrantes.*.apellido_paterno' => [$presencia, 'string', new SinCaracteresDeControl('el apellido paterno'), new ConLetras('el apellido paterno'), 'max:100'],
            'integrantes.*.apellido_materno' => ['nullable', 'string', new SinCaracteresDeControl('el apellido materno'), new ConLetras('el apellido materno'), 'max:100'],
            // Número entero (no texto) entre 0 y 120, como lo exige la base.
            'integrantes.*.edad' => ['required', 'integer:strict', 'between:0,120'],
            'integrantes.*.documentos' => ['sometimes', 'array'],
            ...collect(self::DOCUMENTOS)->mapWithKeys(fn (string $documento) => [
                "integrantes.*.documentos.{$documento}" => ['sometimes', 'boolean:strict'],
            ])->all(),
            'integrantes.*.firma_tutor' => ['sometimes', 'boolean:strict'],
            'municipio' => [$presencia, 'string', new SinCaracteresDeControl('el municipio'), new ConLetras('el municipio'), 'max:150'],
            'grupo' => ['nullable', 'string', new SinCaracteresDeControl('el grupo'), new ConLetras('el grupo'), 'max:150'],
            'telefono' => ['nullable', 'string', new SinCaracteresDeControl('el teléfono'), 'max:20', 'regex:/\A[0-9 +()-]+\z/', new ConDigitos(self::DIGITOS_MINIMOS_DEL_TELEFONO, 'El teléfono')],
            'observaciones' => ['nullable', 'string', new SinCaracteresDeControl('las observaciones', multilinea: true), 'max:1000'],
            'numero_tarjeta' => [$presencia, 'integer:strict', 'min:1', 'max:'.self::NUMERO_TARJETA_MAXIMO],
            'categoria_manual' => ['nullable', 'string', Rule::exists('categorias', 'clave')->where('concurso_id', $concursoId)->where('activo', true)],
            'categoria_observacion' => [
                'nullable', 'required_with:categoria_manual', Rule::prohibitedIf(fn (): bool => ! $this->filled('categoria_manual')),
                'string', new SinCaracteresDeControl('la observación'), 'max:1000',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'estilo.required' => 'Elige el estilo.',
            'estilo.string' => 'El estilo debe ser la clave del catálogo.',
            'estilo.exists' => 'El estilo no está en el catálogo del concurso.',
            'integrantes.required' => 'Faltan los integrantes de la pareja.',
            'integrantes.array' => 'Los integrantes deben ser una lista.',
            'integrantes.list' => 'Los integrantes deben ser una lista.',
            'integrantes.size' => 'La pareja debe tener exactamente 2 integrantes.',
            'integrantes.*.required' => 'Faltan los datos del integrante.',
            'integrantes.*.array' => 'Los datos del integrante deben ser un objeto.',
            'integrantes.*.nombres.required' => 'Escribe el nombre del integrante.',
            'integrantes.*.nombres.string' => 'El nombre debe ser texto.',
            'integrantes.*.nombres.max' => 'El nombre no puede tener más de 100 caracteres.',
            'integrantes.*.apellido_paterno.required' => 'Escribe el apellido paterno del integrante.',
            'integrantes.*.apellido_paterno.string' => 'El apellido paterno debe ser texto.',
            'integrantes.*.apellido_paterno.max' => 'El apellido paterno no puede tener más de 100 caracteres.',
            'integrantes.*.apellido_materno.string' => 'El apellido materno debe ser texto.',
            'integrantes.*.apellido_materno.max' => 'El apellido materno no puede tener más de 100 caracteres.',
            'integrantes.*.edad.required' => 'Falta la edad del integrante.',
            'integrantes.*.edad.integer' => 'La edad debe ser un número entero de años.',
            'integrantes.*.edad.between' => 'La edad debe estar entre 0 y 120 años.',
            'integrantes.*.documentos.array' => 'Los documentos deben ser un objeto con marcas de recibido.',
            'integrantes.*.documentos.*.boolean' => 'Cada documento se marca con true o false.',
            'integrantes.*.firma_tutor.boolean' => 'La firma de tutor se marca con true o false.',
            'municipio.required' => 'Escribe el municipio.',
            'municipio.string' => 'El municipio debe ser texto.',
            'municipio.max' => 'El municipio no puede tener más de 150 caracteres.',
            'grupo.string' => 'El grupo debe ser texto.',
            'grupo.max' => 'El grupo no puede tener más de 150 caracteres.',
            'telefono.string' => 'El teléfono debe ser texto.',
            'telefono.max' => 'El teléfono no puede tener más de 20 caracteres.',
            'telefono.regex' => 'El teléfono solo puede tener números, espacios, +, guiones y paréntesis.',
            'observaciones.string' => 'Las observaciones deben ser texto.',
            'observaciones.max' => 'Las observaciones no pueden tener más de 1000 caracteres.',
            'numero_tarjeta.required' => 'Escribe el número de la tarjeta.',
            'numero_tarjeta.integer' => 'El número de tarjeta debe ser un número entero.',
            'numero_tarjeta.min' => 'El número de tarjeta debe ser mayor que 0.',
            'numero_tarjeta.max' => 'El número de tarjeta no existe en el concurso.',
            'categoria_manual.string' => 'La categoría debe ser la clave del catálogo.',
            'categoria_manual.exists' => 'La categoría no está en el catálogo del concurso.',
            'categoria_observacion.required_with' => 'Escribe por qué cambias la categoría.',
            'categoria_observacion.prohibited' => 'La observación solo va si cambias la categoría: envía también categoria_manual.',
            'categoria_observacion.string' => 'La observación debe ser texto.',
            'categoria_observacion.max' => 'La observación no puede tener más de 1000 caracteres.',
        ];
    }

    private static function integranteNormalizado(mixed $integrante): mixed
    {
        if (! is_array($integrante)) {
            return $integrante;
        }

        foreach (self::TEXTOS_DEL_INTEGRANTE as $campo) {
            if (is_string($integrante[$campo] ?? null)) {
                $integrante[$campo] = self::deUnaLinea($integrante[$campo]);
            }
        }

        return $integrante;
    }

    /**
     * Un texto que queda vacío es uno que no se capturó: nulo, como los que ya llegan vacíos
     * (ConvertEmptyStringsToNull).
     */
    private static function deUnaLinea(string $texto): ?string
    {
        $normalizado = TextoDeCaptura::deUnaLinea($texto);

        return $normalizado === '' ? null : $normalizado;
    }
}
