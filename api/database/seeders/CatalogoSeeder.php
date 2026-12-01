<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Categoria;
use App\Models\Concurso;
use App\Models\Estilo;
use App\Models\Mesa;
use App\Models\Tarjeta;
use Illuminate\Database\Seeder;

/**
 * Catálogos del concurso 2027 (docs/DATABASE.md §9): concurso NF27, 6 estilos, 3 categorías,
 * 3 mesas con sus rangos de tarjetas y las tarjetas 1–800.
 *
 * Idempotente: se puede correr varias veces. Son los datos iniciales; después se configuran en la
 * base. Las tarjetas se generan a partir de los rangos que haya en la tabla mesas, más la reserva
 * central (mesa_id nulo, asignable solo por encargado_evento; la regla va en la aplicación).
 */
final class CatalogoSeeder extends Seeder
{
    public const CLAVE_CONCURSO = 'NF27';

    public const RESERVA_DESDE = 751;

    public const RESERVA_HASTA = 800;

    /**
     * Orden de la convocatoria.
     *
     * @var array<string, string>
     */
    private const ESTILOS = [
        'tamaulipeco' => 'Tamaulipeco',
        'veracruzano' => 'Veracruzano',
        'queretano' => 'Queretano',
        'hidalguense' => 'Hidalguense',
        'potosino' => 'Potosino',
        'poblano' => 'Poblano',
    ];

    /**
     * Categoría (clave, nombre, edad mínima, edad máxima o null) y su mesa (nombre, rango de tarjetas).
     *
     * @var list<array{clave: string, nombre: string, edad_min: int, edad_max: int|null, mesa: string, desde: int, hasta: int}>
     */
    private const CATEGORIAS = [
        ['clave' => 'infantil', 'nombre' => 'Infantil', 'edad_min' => 6, 'edad_max' => 12, 'mesa' => 'Mesa Infantil', 'desde' => 1, 'hasta' => 250],
        ['clave' => 'juvenil', 'nombre' => 'Juvenil', 'edad_min' => 13, 'edad_max' => 17, 'mesa' => 'Mesa Juvenil', 'desde' => 251, 'hasta' => 500],
        ['clave' => 'adulto', 'nombre' => 'Adulto', 'edad_min' => 18, 'edad_max' => null, 'mesa' => 'Mesa Adulto', 'desde' => 501, 'hasta' => 750],
    ];

    public function run(): void
    {
        $concurso = Concurso::query()->updateOrCreate(['clave' => self::CLAVE_CONCURSO], [
            'nombre' => 'XLII Concurso Nacional de Huapango Profesional',
            'edicion' => 'XLII',
            'fecha_inicio' => '2027-02-05',
            'fecha_fin' => '2027-02-06',
            'fecha_corte_edad' => '2027-02-05',
            'cuota_inscripcion' => '300.00',
            'diferencia_edad_maxima' => 4,
            'total_tarjetas' => self::RESERVA_HASTA,
            'activo' => true,
        ]);

        $orden = 0;
        foreach (self::ESTILOS as $clave => $nombre) {
            Estilo::query()->updateOrCreate(
                ['concurso_id' => $concurso->id, 'clave' => $clave],
                ['nombre' => $nombre, 'orden' => ++$orden, 'activo' => true],
            );
        }

        foreach (self::CATEGORIAS as $indice => $datos) {
            $categoria = Categoria::query()->updateOrCreate(
                ['concurso_id' => $concurso->id, 'clave' => $datos['clave']],
                [
                    'nombre' => $datos['nombre'],
                    'edad_min' => $datos['edad_min'],
                    'edad_max' => $datos['edad_max'],
                    'orden' => $indice + 1,
                    'activo' => true,
                ],
            );

            Mesa::query()->updateOrCreate(
                ['concurso_id' => $concurso->id, 'nombre' => $datos['mesa']],
                [
                    'categoria_id' => $categoria->id,
                    'tarjeta_desde' => $datos['desde'],
                    'tarjeta_hasta' => $datos['hasta'],
                    'activo' => true,
                ],
            );
        }

        $this->sembrarTarjetas($concurso);
    }

    /**
     * Una fila por número: los de cada mesa según su rango en la tabla mesas, y la reserva central
     * con mesa_id nulo.
     */
    private function sembrarTarjetas(Concurso $concurso): void
    {
        /** @var array<int, int|null> $mesaPorNumero */
        $mesaPorNumero = [];

        foreach ($concurso->mesas()->get() as $mesa) {
            foreach (range($mesa->tarjeta_desde, $mesa->tarjeta_hasta) as $numero) {
                $mesaPorNumero[$numero] = $mesa->id;
            }
        }

        foreach (range(self::RESERVA_DESDE, self::RESERVA_HASTA) as $numero) {
            $mesaPorNumero[$numero] ??= null;
        }

        $filas = [];
        foreach ($mesaPorNumero as $numero => $mesaId) {
            $filas[] = ['concurso_id' => $concurso->id, 'numero' => $numero, 'mesa_id' => $mesaId];
        }

        foreach (array_chunk($filas, 500) as $lote) {
            Tarjeta::query()->upsert($lote, ['concurso_id', 'numero'], ['mesa_id']);
        }
    }
}
