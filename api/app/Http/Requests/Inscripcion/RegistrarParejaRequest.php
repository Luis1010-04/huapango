<?php

declare(strict_types=1);

namespace App\Http\Requests\Inscripcion;

use App\Actions\Inscripcion\DatosAltaPareja;
use App\Actions\Inscripcion\DatosIntegrante;

/**
 * Datos del alta de una pareja (docs/API.md §4): los comunes con la previsualización
 * (DatosDeParejaRequest), completos, y la cabecera Idempotency-Key, obligatoria y con un UUID.
 */
final class RegistrarParejaRequest extends DatosDeParejaRequest
{
    protected function exigeDatosCompletos(): bool
    {
        return true;
    }

    /**
     * La cabecera entra a la validación como idempotency_key.
     */
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $this->merge(['idempotency_key' => $this->header('Idempotency-Key')]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['idempotency_key' => ['required', 'uuid'], ...parent::rules()];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'idempotency_key.required' => 'Falta la cabecera Idempotency-Key: envía un UUID nuevo por cada alta.',
            'idempotency_key.uuid' => 'La cabecera Idempotency-Key debe ser un UUID.',
            ...parent::messages(),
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
