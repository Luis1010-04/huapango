<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Categoria;
use App\Models\Concurso;
use App\Models\Estilo;
use App\Models\Mesa;
use App\Models\Tarjeta;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Catálogos del concurso 2027 (docs/DATABASE.md §9): concurso NF27 con su reserva central de
 * tarjetas, 6 estilos, 3 categorías, 3 mesas con sus rangos de tarjetas y las tarjetas 1–800.
 *
 * Manda la base. Los valores de aquí son solo los iniciales: el seeder crea lo que falta y nunca
 * modifica lo que ya existe (cuota, fechas, rangos de edad, estilos desactivados, rangos de las
 * mesas, reserva). Volver a correrlo no revierte la configuración hecha en la base.
 *
 * Tarjetas: crea las que falten según los rangos guardados en la tabla mesas y la reserva guardada
 * en concursos (mesa_id nulo; asignable solo por encargado_evento, regla que va en la aplicación).
 * No modifica las existentes. Si alguna ya no coincide con los rangos (por ejemplo, porque se editó
 * el rango de una mesa), lo avisa por consola sin corregirlo: regenerar las tarjetas será un
 * comando explícito posterior.
 */
final class CatalogoSeeder extends Seeder
{
    public const CLAVE_CONCURSO = 'NF27';

    /** Reserva central inicial; después vive en concursos.reserva_desde y reserva_hasta. */
    private const RESERVA_DESDE = 751;

    private const RESERVA_HASTA = 800;

    /** Cuántos números de ejemplo se muestran en el aviso de tarjetas inconsistentes. */
    private const EJEMPLOS_EN_AVISO = 10;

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
        $concurso = Concurso::query()->firstOrCreate(['clave' => self::CLAVE_CONCURSO], [
            'nombre' => 'XLII Concurso Nacional de Huapango Profesional',
            'edicion' => 'XLII',
            'fecha_inicio' => '2027-02-05',
            'fecha_fin' => '2027-02-06',
            'fecha_corte_edad' => '2027-02-05',
            'cuota_inscripcion' => '300.00',
            'diferencia_edad_maxima' => 4,
            'total_tarjetas' => self::RESERVA_HASTA,
            'reserva_desde' => self::RESERVA_DESDE,
            'reserva_hasta' => self::RESERVA_HASTA,
            'activo' => true,
        ]);

        $orden = 0;
        foreach (self::ESTILOS as $clave => $nombre) {
            Estilo::query()->firstOrCreate(
                ['concurso_id' => $concurso->id, 'clave' => $clave],
                ['nombre' => $nombre, 'orden' => ++$orden, 'activo' => true],
            );
        }

        foreach (self::CATEGORIAS as $indice => $datos) {
            $categoria = Categoria::query()->firstOrCreate(
                ['concurso_id' => $concurso->id, 'clave' => $datos['clave']],
                [
                    'nombre' => $datos['nombre'],
                    'edad_min' => $datos['edad_min'],
                    'edad_max' => $datos['edad_max'],
                    'orden' => $indice + 1,
                    'activo' => true,
                ],
            );

            Mesa::query()->firstOrCreate(
                ['concurso_id' => $concurso->id, 'nombre' => $datos['mesa']],
                [
                    'categoria_id' => $categoria->id,
                    'tarjeta_desde' => $datos['desde'],
                    'tarjeta_hasta' => $datos['hasta'],
                    'activo' => true,
                ],
            );
        }

        $this->crearTarjetasFaltantes($concurso);
        $this->avisarTarjetasInconsistentes($concurso);
    }

    /**
     * Una fila por número que falte: los de cada mesa según su rango en la tabla mesas, y los de
     * la reserva central (concursos.reserva_desde–reserva_hasta) con mesa_id nulo. Los triggers de
     * mesas garantizan que la reserva y los rangos no se traslapan.
     */
    private function crearTarjetasFaltantes(Concurso $concurso): void
    {
        /** @var array<int, int|null> $mesaPorNumero */
        $mesaPorNumero = [];

        if ($concurso->reserva_desde !== null && $concurso->reserva_hasta !== null) {
            foreach (range($concurso->reserva_desde, $concurso->reserva_hasta) as $numero) {
                $mesaPorNumero[$numero] = null;
            }
        }

        foreach ($concurso->mesas()->get() as $mesa) {
            foreach (range($mesa->tarjeta_desde, $mesa->tarjeta_hasta) as $numero) {
                $mesaPorNumero[$numero] = $mesa->id;
            }
        }

        $existentes = array_flip($concurso->tarjetas()->pluck('numero')->all());
        $ahora = now();
        $filas = [];
        foreach ($mesaPorNumero as $numero => $mesaId) {
            if (! isset($existentes[$numero])) {
                $filas[] = [
                    'concurso_id' => $concurso->id,
                    'numero' => $numero,
                    'mesa_id' => $mesaId,
                    'created_at' => $ahora,
                    'updated_at' => $ahora,
                ];
            }
        }

        // ON CONFLICT DO NOTHING: si otro proceso creó el mismo número en paralelo, se respeta.
        foreach (array_chunk($filas, 500) as $lote) {
            Tarjeta::query()->insertOrIgnore($lote);
        }
    }

    /**
     * Avisa (sin corregir) de las tarjetas cuyo mesa_id no es el de la mesa cuyo rango las contiene:
     * nulo si no cae en ninguna mesa (reserva u otro número suelto).
     */
    private function avisarTarjetasInconsistentes(Concurso $concurso): void
    {
        $numeros = DB::table('tarjetas as t')
            ->leftJoin('mesas as m', fn (JoinClause $union) => $union
                ->on('m.concurso_id', '=', 't.concurso_id')
                ->on('t.numero', '>=', 'm.tarjeta_desde')
                ->on('t.numero', '<=', 'm.tarjeta_hasta'))
            ->where('t.concurso_id', $concurso->id)
            ->whereRaw('t.mesa_id IS DISTINCT FROM m.id')
            ->orderBy('t.numero')
            ->pluck('t.numero');

        if ($numeros->isEmpty()) {
            return;
        }

        $ejemplos = $numeros->take(self::EJEMPLOS_EN_AVISO)->implode(', ');
        if ($numeros->count() > self::EJEMPLOS_EN_AVISO) {
            $ejemplos .= ', …';
        }

        $this->command?->warn(sprintf(
            '%d tarjetas de %s no coinciden con el rango de su mesa (%s). No se corrigen: regenerar las tarjetas será un comando aparte.',
            $numeros->count(),
            $concurso->clave,
            $ejemplos,
        ));
    }
}
