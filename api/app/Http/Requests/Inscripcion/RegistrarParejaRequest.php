<?php

declare(strict_types=1);

namespace App\Http\Requests\Inscripcion;

use App\Actions\Inscripcion\DatosAltaPareja;
use App\Actions\Inscripcion\DatosIntegrante;
use App\Models\User;
use App\Rules\ListaEnJson;
use App\Rules\SinCaracteresDeControl;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Datos del alta de una pareja (docs/API.md §4). El estilo y la categoría manual se validan contra el
 * concurso de la mesa del capturador. La cabecera Idempotency-Key es obligatoria y debe ser un UUID. El
 * permiso lo exige la ruta (inscripciones.crear con la habilidad registro:escribir).
 */
final class RegistrarParejaRequest extends FormRequest
{
    /** El mayor número que cabe en tarjetas.numero (integer); más allá, la consulta fallaría. */
    private const NUMERO_TARJETA_MAXIMO = 2_147_483_647;

    private const DOCUMENTOS = ['acta', 'curp', 'ine', 'foto', 'hoja_preregistro'];

    public function authorize(): bool
    {
        return true;
    }

    /**
     * La cabecera entra a la validación como idempotency_key.
     */
    protected function prepareForValidation(): void
    {
        $this->merge(['idempotency_key' => $this->header('Idempotency-Key')]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $usuario = $this->user();
        $concursoId = $usuario instanceof User ? $usuario->mesa?->concurso_id : null;

        return [
            'idempotency_key' => ['required', 'uuid'],
            'estilo' => ['required', 'string', Rule::exists('estilos', 'clave')->where('concurso_id', $concursoId)->where('activo', true)],
            'integrantes' => ['required', 'array', 'list', new ListaEnJson($this->getContent(), 'Los integrantes deben ser una lista.'), 'size:2'],
            'integrantes.*' => ['required', 'array'],
            'integrantes.*.nombres' => ['required', 'string', new SinCaracteresDeControl('el nombre'), 'max:100'],
            'integrantes.*.apellido_paterno' => ['required', 'string', new SinCaracteresDeControl('el apellido paterno'), 'max:100'],
            'integrantes.*.apellido_materno' => ['nullable', 'string', new SinCaracteresDeControl('el apellido materno'), 'max:100'],
            'integrantes.*.edad' => ['required', 'integer:strict', 'between:0,120'],
            'integrantes.*.documentos' => ['sometimes', 'array'],
            ...collect(self::DOCUMENTOS)->mapWithKeys(fn (string $documento) => [
                "integrantes.*.documentos.{$documento}" => ['sometimes', 'boolean:strict'],
            ])->all(),
            'integrantes.*.firma_tutor' => ['sometimes', 'boolean:strict'],
            'municipio' => ['required', 'string', new SinCaracteresDeControl('el municipio'), 'max:150'],
            'grupo' => ['nullable', 'string', new SinCaracteresDeControl('el grupo'), 'max:150'],
            'telefono' => ['nullable', 'string', new SinCaracteresDeControl('el teléfono'), 'max:20', 'regex:/\A[0-9 +()-]+\z/'],
            'observaciones' => ['nullable', 'string', new SinCaracteresDeControl('las observaciones', multilinea: true), 'max:1000'],
            'numero_tarjeta' => ['required', 'integer:strict', 'min:1', 'max:'.self::NUMERO_TARJETA_MAXIMO],
            'categoria_manual' => ['nullable', 'string', Rule::exists('categorias', 'clave')->where('concurso_id', $concursoId)->where('activo', true)],
            'categoria_observacion' => ['nullable', 'required_with:categoria_manual', 'string', new SinCaracteresDeControl('la observación'), 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'idempotency_key.required' => 'Falta la cabecera Idempotency-Key: envía un UUID nuevo por cada alta.',
            'idempotency_key.uuid' => 'La cabecera Idempotency-Key debe ser un UUID.',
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
            'categoria_observacion.string' => 'La observación debe ser texto.',
            'categoria_observacion.max' => 'La observación no puede tener más de 1000 caracteres.',
        ];
    }

    /**
     * La Idempotency-Key ya validada (obligatoria), en minúsculas.
     */
    public function idempotencyKey(): string
    {
        return $this->string('idempotency_key')->lower()->value();
    }

    public function datos(): DatosAltaPareja
    {
        /** @var array{0: array<string, mixed>, 1: array<string, mixed>} $integrantes */
        $integrantes = $this->validated('integrantes');

        return new DatosAltaPareja(
            estilo: $this->string('estilo')->value(),
            integrantes: [$this->integrante($integrantes[0]), $this->integrante($integrantes[1])],
            municipio: $this->string('municipio')->value(),
            grupo: $this->texto('grupo'),
            telefono: $this->texto('telefono'),
            observaciones: $this->texto('observaciones'),
            numeroTarjeta: $this->integer('numero_tarjeta'),
            categoriaManual: $this->texto('categoria_manual'),
            categoriaObservacion: $this->texto('categoria_observacion'),
        );
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private function integrante(array $datos): DatosIntegrante
    {
        /** @var array<string, bool> $documentos */
        $documentos = is_array($datos['documentos'] ?? null) ? $datos['documentos'] : [];

        return new DatosIntegrante(
            nombres: (string) $datos['nombres'],
            apellidoPaterno: (string) $datos['apellido_paterno'],
            apellidoMaterno: isset($datos['apellido_materno']) ? (string) $datos['apellido_materno'] : null,
            edad: (int) $datos['edad'],
            docActa: $documentos['acta'] ?? false,
            docCurp: $documentos['curp'] ?? false,
            docIne: $documentos['ine'] ?? false,
            docFoto: $documentos['foto'] ?? false,
            docHojaPreregistro: $documentos['hoja_preregistro'] ?? false,
            firmaTutor: ($datos['firma_tutor'] ?? false) === true,
        );
    }

    /**
     * Texto opcional: nulo si no vino (los vacíos ya llegan nulos por ConvertEmptyStringsToNull).
     */
    private function texto(string $campo): ?string
    {
        $valor = $this->input($campo);

        return is_string($valor) ? $valor : null;
    }
}
