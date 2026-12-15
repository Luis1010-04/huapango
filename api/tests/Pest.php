<?php

use App\Enums\Rol;
use App\Models\Categoria;
use App\Models\Concurso;
use App\Models\Estilo;
use App\Models\Integrante;
use App\Models\Mesa;
use App\Models\Pareja;
use App\Models\Tarjeta;
use App\Models\User;
use Database\Factories\ParejaFactory;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Assert;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| Las pruebas de Feature arrancan Laravel y usan RefreshDatabase contra PostgreSQL
| (base huapango_test, ver phpunit.xml).
|
| Las de Concurrencia lanzan procesos PHP aparte, cada uno con su conexión: no verían datos dentro
| de la transacción sin confirmar de RefreshDatabase, así que confirman sus datos y cada prueba
| borra al terminar exactamente las filas que creó. No se usa DatabaseTruncation: la bitácora
| rechaza TRUNCATE (también en cascada desde concursos o users).
|
| Las migraciones corren una sola vez por proceso, con la misma marca que usa RefreshDatabase.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

pest()->extend(TestCase::class)
    ->beforeEach(function () {
        if (! RefreshDatabaseState::$migrated) {
            $this->artisan('migrate:fresh');
            RefreshDatabaseState::$migrated = true;
        }
    })
    ->in('Concurrencia');

/*
|--------------------------------------------------------------------------
| Funciones de apoyo
|--------------------------------------------------------------------------
*/

/**
 * Comprueba que PostgreSQL rechaza $accion por la restricción (o el trigger) $restriccion.
 *
 * La acción corre en un savepoint (DB::transaction anidada): tras el error, la transacción de
 * RefreshDatabase sigue usable y la prueba puede verificar que no cambió nada.
 */
function esperarRechazo(string $restriccion, Closure $accion): void
{
    expect(fn () => DB::transaction($accion))->toThrow(QueryException::class, $restriccion);
}

/**
 * Ruta de un archivo de docs/, que vive en la raíz del monorepo, fuera de api/. En CI está en el
 * checkout; en Docker, el servicio app lo monta de solo lectura en /var/www/docs (docker-compose.yml).
 * Si falta, la prueba falla diciendo cómo arreglarlo (no con un error de archivo ni omitiéndose).
 */
function rutaEnDocs(string $archivo): string
{
    $ruta = dirname(__DIR__, 2).'/docs/'.$archivo;

    if (! is_file($ruta)) {
        Assert::fail(
            "No encuentro docs/{$archivo} (buscado en {$ruta}). Las pruebas que comparan el código con los "
            .'documentos leen docs/ de la raíz del monorepo. En Docker, el servicio app lo monta en '
            .'/var/www/docs (docker-compose.yml): si el contenedor se creó antes de ese montaje, recréalo '
            .'con `make up`.',
        );
    }

    return $ruta;
}

/**
 * Texto de un archivo de docs/ (ver rutaEnDocs()).
 */
function documentoDeDocs(string $archivo): string
{
    return (string) file_get_contents(rutaEnDocs($archivo));
}

/** PIN de los usuarios de las pruebas de acceso (se pasa como password: el modelo lo guarda con hash). */
const PIN_CORRECTO = '482915';

/** Un PIN válido de formato que no es el de nadie. */
const PIN_INCORRECTO = '913570';

/**
 * Usuario activo con el rol dado; si es capturador, con una mesa nueva.
 *
 * @param  array<string, mixed>  $atributos
 */
function usuarioConRol(Rol $rol, array $atributos = []): User
{
    $factory = $rol === Rol::Capturador ? User::factory()->capturador() : User::factory()->conRol($rol);

    return $factory->create($atributos);
}

/**
 * Token de Sanctum del usuario, con las habilidades de su rol (como lo emite el login) o las dadas.
 *
 * @param  list<string>|null  $habilidades
 */
function tokenDe(User $usuario, ?array $habilidades = null, string $dispositivo = 'tableta-prueba'): string
{
    return $usuario->createToken($dispositivo, $habilidades ?? $usuario->role->habilidades())->plainTextToken;
}

/**
 * POST /api/v1/auth/login desde la IP dada (la que Nginx entrega en REMOTE_ADDR).
 */
function intentarLogin(string $username, string $pin, string $dispositivo = 'tableta-prueba', string $ip = '192.168.1.20'): TestResponse
{
    return test()->withServerVariables(['REMOTE_ADDR' => $ip])->postJson('/api/v1/auth/login', [
        'username' => $username,
        'pin' => $pin,
        'device_name' => $dispositivo,
    ]);
}

/**
 * Concurso con las categorías de 2027 (Infantil 6–12, Juvenil 13–17, Adulto 18+), diferencia máxima
 * de 4 años, la reserva central 751–800 y una mesa por categoría con sus rangos de tarjetas (1–250,
 * 251–500, 501–750). Devuelve las mesas por clave de categoría. Las tarjetas no se crean: cada prueba
 * crea las que usa.
 *
 * @return array<string, Mesa>
 */
function mesasDeUnConcurso2027(): array
{
    $concurso = Concurso::factory()->conReserva(751, 800)->create(['diferencia_edad_maxima' => 4]);
    $mesas = [];

    foreach ([
        ['infantil', 'Infantil', 6, 12, 1, 250],
        ['juvenil', 'Juvenil', 13, 17, 251, 500],
        ['adulto', 'Adulto', 18, null, 501, 750],
    ] as $orden => [$clave, $nombre, $edadMin, $edadMax, $desde, $hasta]) {
        $categoria = Categoria::factory()->create([
            'concurso_id' => $concurso->id, 'clave' => $clave, 'nombre' => $nombre,
            'edad_min' => $edadMin, 'edad_max' => $edadMax, 'orden' => $orden + 1,
        ]);
        $mesas[$clave] = Mesa::factory()->create([
            'concurso_id' => $concurso->id, 'categoria_id' => $categoria->id,
            'nombre' => "Mesa {$nombre}", 'tarjeta_desde' => $desde, 'tarjeta_hasta' => $hasta,
        ]);
    }

    return $mesas;
}

/**
 * Concurso 2027 con el estilo "huasteco", las tarjetas 251 y 252 (mesa Juvenil), 10 (mesa Infantil)
 * y 760 (sin mesa, en la reserva central 751–800 del concurso), y un capturador de la mesa Juvenil.
 *
 * @return array{capturador: User, concurso: Concurso, mesas: array<string, Mesa>}
 */
function escenarioDeAlta(): array
{
    $mesas = mesasDeUnConcurso2027();
    $concurso = Concurso::query()->findOrFail($mesas['juvenil']->concurso_id);
    Estilo::factory()->create(['concurso_id' => $concurso->id, 'clave' => 'huasteco', 'nombre' => 'Huasteco']);

    foreach ([251 => 'juvenil', 252 => 'juvenil', 10 => 'infantil'] as $numero => $mesa) {
        Tarjeta::factory()->create(['concurso_id' => $concurso->id, 'numero' => $numero, 'mesa_id' => $mesas[$mesa]->id]);
    }
    Tarjeta::factory()->create(['concurso_id' => $concurso->id, 'numero' => 760, 'mesa_id' => null]);

    return [
        'capturador' => User::factory()->capturador($mesas['juvenil'])->create(),
        'concurso' => $concurso,
        'mesas' => $mesas,
    ];
}

/**
 * Pareja registrada en esa mesa con sus dos integrantes, Ana Sofía Hernández Ruiz (13) y Luis Martínez
 * (14), cuya categoría por edad es la de la mesa.
 *
 * @param  array<string, mixed>  $atributos
 */
function parejaDeMesa(Mesa $mesa, array $atributos = [], ?ParejaFactory $factory = null): Pareja
{
    $pareja = ($factory ?? Pareja::factory())->enMesa($mesa)->create($atributos);

    foreach ([1 => ['Ana Sofía', 'Hernández', 'Ruiz', 13], 2 => ['Luis', 'Martínez', null, 14]] as $posicion => [$nombres, $paterno, $materno, $edad]) {
        Integrante::factory()->for($pareja)->create([
            'posicion' => $posicion, 'nombres' => $nombres, 'apellido_paterno' => $paterno, 'apellido_materno' => $materno,
            'edad' => $edad, 'categoria_edad_id' => $mesa->categoria_id,
        ]);
    }

    return $pareja;
}

/**
 * Los cinco roles que consultan parejas y los tres que no (docs/SRS.md §7, M03).
 */
const ROLES_QUE_CONSULTAN_PAREJAS = [Rol::Capturador, Rol::EncargadoEvento, Rol::Organizador, Rol::Auditor, Rol::Cobrador];

const ROLES_SIN_CONSULTA_DE_PAREJAS = [Rol::AdministradorTecnico, Rol::Jurado, Rol::MaestroCeremonia];

/**
 * Cuerpo válido del alta: pareja Juvenil (15 y 16 años) con la tarjeta 251. $cambios reemplaza
 * campos de primer nivel.
 *
 * @param  array<string, mixed>  $cambios
 * @return array<string, mixed>
 */
function altaDePareja(array $cambios = []): array
{
    return array_replace([
        'estilo' => 'huasteco',
        'integrantes' => [
            integranteDeAlta('Ana Sofía', 'Hernández', 'Ruiz', 15),
            integranteDeAlta('Luis', 'Martínez', null, 16),
        ],
        'municipio' => 'Huejutla de Reyes',
        'grupo' => null,
        'telefono' => '771 123 4567',
        'observaciones' => null,
        'numero_tarjeta' => 251,
    ], $cambios);
}

/**
 * @return array<string, mixed>
 */
function integranteDeAlta(string $nombres, string $apellidoPaterno, ?string $apellidoMaterno, int $edad): array
{
    return [
        'nombres' => $nombres,
        'apellido_paterno' => $apellidoPaterno,
        'apellido_materno' => $apellidoMaterno,
        'edad' => $edad,
        'documentos' => ['acta' => true, 'curp' => true, 'foto' => true],
        'firma_tutor' => $edad < 18,
    ];
}

/**
 * POST /parejas con el token del usuario (habilidades de su rol, o las dadas) y la Idempotency-Key
 * dada o, si no se indica, una nueva (es obligatoria).
 *
 * @param  array<string, mixed>  $cuerpo
 * @param  list<string>|null  $habilidades
 */
function registrarPareja(User $usuario, array $cuerpo, ?string $idempotencyKey = null, ?array $habilidades = null): TestResponse
{
    app('auth')->forgetGuards();

    return test()->withToken(tokenDe($usuario, $habilidades))->postJson('/api/v1/parejas', $cuerpo, [
        'Idempotency-Key' => $idempotencyKey ?? (string) Str::uuid(),
    ]);
}

/**
 * Roles como dataset de Pest, con el valor del rol como nombre del caso.
 *
 * @param  list<Rol>|null  $roles
 * @return array<string, array{0: Rol}>
 */
function rolesComoDataset(?array $roles = null): array
{
    return collect($roles ?? Rol::cases())->mapWithKeys(fn (Rol $rol) => [$rol->value => [$rol]])->all();
}

/**
 * Ejecuta $callback con la variable de entorno $nombre fijada (o quitada, si $valor es null)
 * y la deja como estaba al terminar. Laravel lee primero $_SERVER, luego $_ENV y getenv()
 * (ver phpunit.xml), así que se fijan los tres.
 *
 * Sirve para leer un archivo de config/ con otro valor: require config_path('...') dentro de
 * $callback. NO la combines con $this->refreshApplication(): al reiniciar, Dotenv vuelve a
 * cargar .env y reescribe las variables que él mismo cargó, así que el valor fijado aquí se
 * pierde si .env trae la variable (ver tests/Feature/SwaggerTest.php).
 *
 * @template TResultado
 *
 * @param  Closure(): TResultado  $callback
 * @return TResultado
 */
function conVariableDeEntorno(string $nombre, ?string $valor, Closure $callback): mixed
{
    $anterior = [
        'server' => $_SERVER[$nombre] ?? null,
        'env' => $_ENV[$nombre] ?? null,
        'getenv' => getenv($nombre),
    ];

    $fijar = static function (mixed $server, mixed $env, string|false $getenv) use ($nombre): void {
        if ($server === null) {
            unset($_SERVER[$nombre]);
        } else {
            $_SERVER[$nombre] = $server;
        }

        if ($env === null) {
            unset($_ENV[$nombre]);
        } else {
            $_ENV[$nombre] = $env;
        }

        putenv($getenv === false ? $nombre : "{$nombre}={$getenv}");
    };

    $fijar($valor, $valor, $valor ?? false);

    try {
        return $callback();
    } finally {
        $fijar($anterior['server'], $anterior['env'], $anterior['getenv']);
    }
}
