<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Actions\Inscripcion\GenerarFolio;
use App\Enums\EstadoInscripcion;
use App\Enums\EstadoPareja;
use App\Enums\OrigenCategoria;
use App\Enums\OrigenRegistro;
use App\Enums\Rol;
use App\Models\Categoria;
use App\Models\Concurso;
use App\Models\Estilo;
use App\Models\Integrante;
use App\Models\Mesa;
use App\Models\Pareja;
use App\Models\Tarjeta;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Ramsey\Uuid\Uuid;
use RuntimeException;

/**
 * Cincuenta parejas ficticias para probar el listado y el detalle (docs/API.md §7):
 *
 *     make seed SEEDER=ParejasDemoSeeder
 *
 * Solo corre con APP_ENV=local y solo si se pide así: ni DatabaseSeeder ni DevelopmentSeeder la llaman,
 * porque las pruebas manuales cuentan con tarjetas libres. Necesita los usuarios de DevelopmentSeeder.
 *
 * Los nombres son inventados y los teléfonos, del rango reservado 000. Reparte las parejas entre las tres
 * mesas, los estilos, las categorías y los orígenes, con unas cuantas dadas de baja. Toma las tarjetas
 * libres del final del rango de cada mesa (Infantil 250, 249…) para dejar libres las primeras, y los
 * folios con GenerarFolio, como el alta. No escribe en la bitácora: no son altas hechas por una persona.
 *
 * Idempotente: cada pareja lleva una Idempotency-Key fija y la que ya existe se salta.
 */
final class ParejasDemoSeeder extends Seeder
{
    public const TOTAL = 50;

    private const NOMBRES = [
        'Ana Sofía', 'José Ángel', 'Xóchitl', 'Iván', 'María José', 'Óscar', 'Citlali', 'Andrés', 'Itzel', 'Íñigo', 'Guadalupe', 'Ramón',
        'Nayeli', 'Saúl', 'Belén', 'Joaquín', 'Yaretzi', 'Adrián', 'Lucía', 'Tomás', 'Jimena', 'Efraín', 'Renata', 'Germán', 'Zoé',
    ];

    private const APELLIDOS = [
        'Hernández', 'Núñez', 'Ruiz', 'Peña', 'Martínez', 'Zúñiga', 'Olvera', 'Cortés', 'Ibáñez', 'Del Ángel', 'Lara', 'Güemes', 'Salvador',
        'Rentería', 'Ávila', 'Téllez', 'Muñoz', 'Azuara', 'Bautista',
    ];

    private const MUNICIPIOS = [
        'Huejutla de Reyes', 'Tamazunchale', 'Pánuco', 'Ciudad Valles', 'Jalpan de Serra', 'Xicotepec', 'Tantoyuca', 'Molango de Escamilla',
        'Álamo Temapache', 'Tampico',
    ];

    private const GRUPOS = ['Grupo Xochitl', 'Los Ñandúes de la Sierra', 'Ballet Raíces Huastecas', null, 'Tacón y Tarima', null, 'Flor de Cempoalxóchitl'];

    /** Edades de las parejas de cada mesa; las de "16 y 18" o "12 y 13" caen en la categoría del mayor. */
    private const EDADES = [
        'infantil' => [[8, 9], [10, 12], [6, 7], [11, 11], [12, 13]],
        'juvenil' => [[15, 16], [13, 14], [17, 17], [16, 18], [14, 17]],
        'adulto' => [[24, 26], [19, 18], [35, 31], [42, 40], [21, 29]],
    ];

    private const ESTADOS = [
        EstadoInscripcion::Registrada, EstadoInscripcion::Registrada, EstadoInscripcion::DocumentosVerificados,
        EstadoInscripcion::HojaImpresa, EstadoInscripcion::Confirmada,
    ];

    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException(sprintf(
                'ParejasDemoSeeder se niega a ejecutarse: requiere APP_ENV=local (actual: %s).', app()->environment(),
            ));
        }

        $concurso = Concurso::query()->where('clave', CatalogoSeeder::CLAVE_CONCURSO)->first();
        $mesas = $concurso?->mesas()->with('categoria')->orderBy('id')->get() ?? new Collection;
        $capturadores = User::query()->where('role', Rol::Capturador)->whereIn('mesa_id', $mesas->modelKeys())->orderBy('id')->get()->unique('mesa_id')->keyBy('mesa_id');
        $encargado = User::query()->where('role', Rol::EncargadoEvento)->orderBy('id')->first();

        if ($concurso === null || $encargado === null || $mesas->isEmpty() || $capturadores->count() < $mesas->count()) {
            throw new RuntimeException(
                'Faltan los catálogos o los usuarios de desarrollo (un capturador por mesa y el encargado). Corre antes: make seed SEEDER=DevelopmentSeeder',
            );
        }

        $listaDeMesas = $mesas->all();
        $capturadorPorMesa = $capturadores->all();
        $estilos = Estilo::query()->whereBelongsTo($concurso)->orderBy('orden')->get()->all();
        $categorias = Categoria::query()->whereBelongsTo($concurso)->orderBy('orden')->get();
        $creadas = 0;

        DB::transaction(function () use ($concurso, $listaDeMesas, $capturadorPorMesa, $encargado, $estilos, $categorias, &$creadas): void {
            for ($i = 0; $i < self::TOTAL; $i++) {
                $mesa = $listaDeMesas[$i % count($listaDeMesas)];
                // Vuelta: cuántas parejas lleva ya cada mesa. Con ella avanza lo que se reparte dentro de la mesa.
                $vuelta = intdiv($i, count($listaDeMesas));
                $clave = Uuid::uuid5(Uuid::NAMESPACE_OID, "huapango-pareja-demo-{$i}")->toString();
                $capturador = $capturadorPorMesa[$mesa->id];

                if (Pareja::query()->where('registrada_por', $capturador->id)->where('idempotency_key', $clave)->exists()) {
                    continue;
                }

                $this->crear($i, $vuelta, $clave, $concurso, $mesa, $capturador, $encargado, $estilos[$vuelta % count($estilos)], $categorias);
                $creadas++;
            }
        });

        $this->command?->info("Parejas de demostración creadas: {$creadas} (ya existían: ".(self::TOTAL - $creadas).').');
    }

    /**
     * @param  Collection<int, Categoria>  $categorias  en orden de edad
     */
    private function crear(int $i, int $vuelta, string $clave, Concurso $concurso, Mesa $mesa, User $capturador, User $encargado, Estilo $estilo, Collection $categorias): void
    {
        $edadesDeLaMesa = self::EDADES[$mesa->categoria->clave] ?? self::EDADES['adulto'];
        $edades = $edadesDeLaMesa[$vuelta % count($edadesDeLaMesa)];
        $calculada = self::categoriaDe(max($edades), $categorias);
        // En una de cada seis vueltas el capturador sube la categoría, si hay una superior.
        $superior = $vuelta % 6 === 2 ? $categorias->firstWhere('orden', '>', $calculada->orden) : null;
        $estadoInscripcion = self::ESTADOS[$vuelta % count(self::ESTADOS)];
        $deBaja = $i % 13 === 12;

        $pareja = Pareja::factory()->enMesa($mesa)->create([
            'estilo_id' => $estilo->id,
            'folio' => app(GenerarFolio::class)->handle($concurso),
            'tarjeta_id' => self::ultimaTarjetaLibre($mesa)->id,
            'categoria_id' => ($superior ?? $calculada)->id,
            'categoria_calculada_id' => $calculada->id,
            'categoria_origen' => $superior === null ? OrigenCategoria::Sistema : OrigenCategoria::Capturador,
            'categoria_observacion' => $superior === null ? null : 'La pareja pidió competir en la categoría superior (dato de demostración).',
            'promedio_edad' => array_sum($edades) / 2,
            'diferencia_edad' => abs($edades[0] - $edades[1]),
            'municipio' => self::MUNICIPIOS[$i % count(self::MUNICIPIOS)],
            'grupo' => self::GRUPOS[$i % count(self::GRUPOS)],
            'telefono' => $i % 8 === 7 ? null : sprintf('000 %03d %04d', 100 + $i, 1000 + $i * 37),
            'observaciones' => $i % 9 === 4 ? "Pareja de demostración.\nFalta entregar una foto." : null,
            'origen_registro' => $i % 4 === 3 ? OrigenRegistro::Preregistro : OrigenRegistro::Mesa,
            'estado_inscripcion' => $estadoInscripcion,
            'registrada_por' => $capturador->id,
            'idempotency_key' => $clave,
            // Escalonadas, para que el orden por fecha se note.
            'created_at' => now()->subMinutes((self::TOTAL - $i) * 7),
            ...($deBaja ? [
                'estado' => EstadoPareja::Inactiva,
                'inactivada_at' => now(),
                'inactivada_por' => $encargado->id,
                'motivo_inactivacion' => 'Baja de demostración.',
            ] : []),
        ]);

        foreach ($edades as $indice => $edad) {
            $menor = $edad < 18;
            $completos = $estadoInscripcion !== EstadoInscripcion::Registrada;

            Integrante::factory()->for($pareja)->create([
                'posicion' => $indice + 1,
                'nombres' => self::NOMBRES[($i * 2 + $indice) % count(self::NOMBRES)],
                'apellido_paterno' => self::APELLIDOS[($i * 3 + $indice * 5) % count(self::APELLIDOS)],
                'apellido_materno' => ($i + $indice) % 5 === 0 ? null : self::APELLIDOS[($i * 7 + $indice * 11 + 1) % count(self::APELLIDOS)],
                'edad' => $edad,
                'categoria_edad_id' => self::categoriaDe($edad, $categorias)->id,
                'doc_acta' => $menor,
                'doc_curp' => $menor && $completos,
                'doc_ine' => ! $menor,
                'doc_foto' => $completos,
                'firma_tutor' => $menor && $completos,
            ]);
        }
    }

    /**
     * @param  Collection<int, Categoria>  $categorias
     */
    private static function categoriaDe(int $edad, Collection $categorias): Categoria
    {
        return $categorias->firstOrFail(
            fn (Categoria $categoria): bool => $edad >= $categoria->edad_min && ($categoria->edad_max === null || $edad <= $categoria->edad_max),
        );
    }

    /**
     * La tarjeta de número más alto de la mesa que no tiene una pareja activa.
     */
    private static function ultimaTarjetaLibre(Mesa $mesa): Tarjeta
    {
        return Tarjeta::query()->whereBelongsTo($mesa)
            ->whereDoesntHave('parejas', fn (Builder $parejas) => $parejas->where('estado', EstadoPareja::Activa))
            ->orderByDesc('numero')
            ->firstOrFail();
    }
}
