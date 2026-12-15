<?php

declare(strict_types=1);

namespace App\Http\Requests\Inscripcion;

use App\Actions\Inscripcion\FiltrosDeParejas;
use App\Domain\Inscripcion\TextoDeCaptura;
use App\Enums\EstadoInscripcion;
use App\Enums\EstadoPareja;
use App\Enums\OrdenDeParejas;
use App\Enums\OrigenCategoria;
use App\Rules\SinCaracteresDeControl;
use BackedEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Parámetros del listado de parejas (docs/API.md §4.4). Uno vacío cuenta como no enviado; uno fuera de
 * rango o desconocido es 422, nunca se corrige en silencio. El permiso lo exige la ruta
 * (inscripciones.ver con la habilidad registro:leer).
 */
final class ListarParejasRequest extends FormRequest
{
    private const POR_PAGINA = 25;

    private const POR_PAGINA_MAXIMO = 100;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * Solo los parámetros de la URL (un GET no lleva cuerpo), con la búsqueda y el estilo normalizados
     * igual que en el alta.
     *
     * @return array<array-key, mixed>
     */
    public function validationData(): array
    {
        $datos = $this->query->all();

        if (is_string($datos['q'] ?? null)) {
            $datos['q'] = TextoDeCaptura::deUnaLinea($datos['q']);
        }

        if (is_string($datos['estilo'] ?? null)) {
            $datos['estilo'] = Str::lower($datos['estilo']);
        }

        return $datos;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'between:1,'.self::POR_PAGINA_MAXIMO],
            'q' => ['nullable', 'string', new SinCaracteresDeControl('la búsqueda'), 'max:100'],
            'estilo' => ['nullable', 'string', new SinCaracteresDeControl('el estilo'), Rule::exists('estilos', 'clave')],
            'categoria' => ['nullable', 'string', new SinCaracteresDeControl('la categoría'), Rule::exists('categorias', 'clave')],
            'mesa' => ['nullable', 'integer', Rule::exists('mesas', 'id')],
            'estado' => ['nullable', Rule::in(self::valores(EstadoPareja::cases()))],
            'estado_inscripcion' => ['nullable', Rule::in(self::valores(EstadoInscripcion::cases()))],
            'categoria_origen' => ['nullable', Rule::in(self::valores(OrigenCategoria::cases()))],
            'orden' => ['nullable', Rule::in(OrdenDeParejas::parametros())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $maximo = self::POR_PAGINA_MAXIMO;

        return [
            'page.integer' => 'La página debe ser un número entero.',
            'page.min' => 'La primera página es la 1.',
            'per_page.integer' => 'El tamaño de página debe ser un número entero.',
            'per_page.between' => "El tamaño de página debe estar entre 1 y {$maximo}.",
            'q.string' => 'La búsqueda debe ser texto.',
            'q.max' => 'La búsqueda no puede tener más de 100 caracteres.',
            'estilo.string' => 'El estilo debe ser la clave del catálogo.',
            'estilo.exists' => 'El estilo no está en el catálogo.',
            'categoria.string' => 'La categoría debe ser la clave del catálogo.',
            'categoria.exists' => 'La categoría no está en el catálogo.',
            'mesa.integer' => 'La mesa se identifica por su id (número entero).',
            'mesa.exists' => 'La mesa no existe.',
            'estado.in' => 'El estado debe ser uno de: '.implode(', ', self::valores(EstadoPareja::cases())).'.',
            'estado_inscripcion.in' => 'El estado de la inscripción debe ser uno de: '.implode(', ', self::valores(EstadoInscripcion::cases())).'.',
            'categoria_origen.in' => 'El origen de la categoría debe ser uno de: '.implode(', ', self::valores(OrigenCategoria::cases())).'.',
            'orden.in' => 'Ordena por '.implode(', ', self::valores(OrdenDeParejas::cases())).'; con - al inicio, descendente.',
        ];
    }

    public function filtros(): FiltrosDeParejas
    {
        $orden = $this->texto('orden') ?? OrdenDeParejas::POR_DEFECTO;

        return new FiltrosDeParejas(
            pagina: $this->entero('page') ?? 1,
            porPagina: $this->entero('per_page') ?? self::POR_PAGINA,
            orden: OrdenDeParejas::from(ltrim($orden, '-')),
            descendente: str_starts_with($orden, '-'),
            busqueda: $this->texto('q'),
            estilo: $this->texto('estilo'),
            categoria: $this->texto('categoria'),
            mesaId: $this->entero('mesa'),
            estado: EstadoPareja::tryFrom($this->texto('estado') ?? ''),
            estadoInscripcion: EstadoInscripcion::tryFrom($this->texto('estado_inscripcion') ?? ''),
            categoriaOrigen: OrigenCategoria::tryFrom($this->texto('categoria_origen') ?? ''),
        );
    }

    private function texto(string $parametro): ?string
    {
        $valor = $this->validated($parametro);

        return is_string($valor) && $valor !== '' ? $valor : null;
    }

    private function entero(string $parametro): ?int
    {
        $valor = $this->validated($parametro);

        return is_numeric($valor) ? (int) $valor : null;
    }

    /**
     * @param  list<BackedEnum>  $casos
     * @return list<string>
     */
    private static function valores(array $casos): array
    {
        return array_map(static fn (BackedEnum $caso): string => (string) $caso->value, $casos);
    }
}
