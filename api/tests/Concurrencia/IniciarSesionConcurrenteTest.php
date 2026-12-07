<?php

use App\Enums\Rol;
use App\Models\User;
use Illuminate\Process\Pool;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;

/*
 * Concurrencia real del login (IniciarSesion): varios procesos PHP, cada uno con su conexión a
 * PostgreSQL, intentan entrar a la vez con el mismo usuario. Usa la misma barrera que
 * GenerarFolioConcurrenteTest (ver tests/Concurrencia/fixtures/intentar-login.php).
 *
 * Qué protege cada bloqueo (comprobado a mano el 2026-12-01, quitándolos sin hacer commit):
 * - Usuario real: el FOR UPDATE de la fila ya da la cuenta exacta por sí solo. Sin el bloqueo
 *   consultivo, la prueba de la cuenta del usuario real sigue pasando; sin los dos bloqueos falla
 *   (los 8 procesos reciben 401 y ninguno 429: el contador pierde fallos).
 * - Usuario inexistente: no hay fila que bloquear. Sin el bloqueo consultivo, el contador en caché
 *   pierde fallos (8 veces 401, ningún 429), ningún login espera el bloqueo y el promedio del
 *   usuario real sale 3,8 veces el del inexistente.
 * Así que, para el usuario real, el bloqueo consultivo se justifica por igualar los dos caminos:
 * con él, los intentos simultáneos contra un mismo usuario se atienden de uno en uno, exista o no,
 * y el tiempo de respuesta no revela cuál existe. Las dos últimas pruebas lo verifican; la de la
 * espera es exacta (no mide tiempos) y es la principal.
 *
 * Los procesos usan CACHE_STORE=database (el contador del inexistente queda en la tabla cache, en
 * la misma transacción) y bcrypt de 10 rondas en el PIN real y en el señuelo, para que la sección
 * crítica dure lo suficiente como para que dos intentos sin bloqueo se encimen.
 *
 * Los procesos hijos solo ven datos confirmados: la prueba confirma su usuario y al terminar borra
 * lo que creó (usuarios y entradas de caché). La bitácora es solo de inserción: sus filas se quedan
 * hasta el siguiente migrate:fresh.
 */

const RONDAS_BCRYPT_CONCURRENCIA = 10;

afterEach(function () {
    User::query()->where('username', 'like', 'concurrencia-%')->delete();
    DB::table('cache')->where('key', 'like', '%acceso:%')->delete();
});

/**
 * Usuario real (jurado: no necesita mesa) con el PIN de las pruebas en bcrypt de 10 rondas. Se
 * escribe el hash directo en la tabla: el cast "hashed" del modelo rechaza un costo mayor que el
 * configurado en las pruebas (4 rondas).
 */
function usuarioParaLoginConcurrente(): User
{
    $usuario = usuarioConRol(Rol::Jurado, ['username' => 'concurrencia-'.Str::lower(Str::random(8))]);
    DB::table('users')->where('id', $usuario->id)->update([
        'password' => Hash::make(PIN_CORRECTO, ['rounds' => RONDAS_BCRYPT_CONCURRENCIA]),
    ]);

    return $usuario;
}

/**
 * @return array<string, string>
 */
function entornoDeLoginConcurrente(int $maxIntentos): array
{
    return [
        'APP_ENV' => 'testing',
        'DB_DATABASE' => DB::connection()->getDatabaseName(),
        'CACHE_STORE' => 'database',
        'BCRYPT_ROUNDS' => (string) RONDAS_BCRYPT_CONCURRENCIA,
        'LOGIN_MAX_INTENTOS' => (string) $maxIntentos,
    ];
}

/**
 * $procesos intentos fallidos simultáneos contra $username. Devuelve el estado y la duración de cada uno.
 *
 * @return list<array{estado: int, ms: float}>
 */
function loginsFallidosSimultaneos(string $username, int $procesos, int $maxIntentos): array
{
    $barrera = sys_get_temp_dir().'/login-'.bin2hex(random_bytes(6));
    File::ensureDirectoryExists($barrera);
    // Usuario real aparte para calentar ese camino en cada proceso, sin tocar la cuenta de $username.
    $calentamiento = usuarioParaLoginConcurrente()->username;

    try {
        $pool = Process::pool(function (Pool $pool) use ($username, $procesos, $maxIntentos, $barrera, $calentamiento) {
            foreach (range(1, $procesos) as $proceso) {
                $pool->path(base_path())
                    ->env(entornoDeLoginConcurrente($maxIntentos))
                    ->timeout(180)
                    ->command([PHP_BINARY, 'tests/Concurrencia/fixtures/intentar-login.php', $username, PIN_INCORRECTO, $barrera, $calentamiento]);
            }
        })->start();

        // Espera a que todos estén listos (o a que alguno termine antes, por error).
        $limite = microtime(true) + 120;
        while (count(File::glob($barrera.'/listo-*')) < $procesos
            && $pool->running()->count() === $procesos
            && microtime(true) < $limite) {
            usleep(1000);
        }
        $listos = count(File::glob($barrera.'/listo-*'));
        touch($barrera.'/go');
        $resultados = $pool->wait();
    } finally {
        File::deleteDirectory($barrera);
    }

    expect($listos)->toBe($procesos);

    return $resultados->collect()->map(function ($resultado) {
        expect($resultado->successful())->toBeTrue($resultado->errorOutput());

        return json_decode(trim($resultado->output()), true, flags: JSON_THROW_ON_ERROR);
    })->values()->all();
}

/**
 * Si algún otro proceso espera el bloqueo consultivo que tiene esta conexión.
 */
function alguienEsperaMiBloqueoConsultivo(): bool
{
    return (bool) DB::scalar(<<<'SQL'
        SELECT EXISTS (
            SELECT 1
            FROM pg_locks espera
            JOIN pg_locks propio
              ON propio.locktype = 'advisory' AND propio.granted AND propio.pid = pg_backend_pid()
             AND espera.classid = propio.classid AND espera.objid = propio.objid AND espera.objsubid = propio.objsubid
            WHERE espera.locktype = 'advisory' AND NOT espera.granted
        )
        SQL);
}

it('cuenta exactamente N fallos simultáneos de un usuario real y bloquea en el último', function () {
    $procesos = 8;
    $usuario = usuarioParaLoginConcurrente();

    $resultados = loginsFallidosSimultaneos($usuario->username, $procesos, maxIntentos: $procesos);

    expect(collect($resultados)->pluck('estado')->sort()->values()->all())
        ->toBe([...array_fill(0, $procesos - 1, 401), 429]);
    expect($usuario->fresh())
        ->intentos_fallidos->toBe($procesos)
        ->bloqueado_hasta->not->toBeNull();
});

it('cuenta exactamente N fallos simultáneos de un usuario inexistente y bloquea en el último', function () {
    $procesos = 8;
    $username = 'no-existe-'.Str::lower(Str::random(8));

    $resultados = loginsFallidosSimultaneos($username, $procesos, maxIntentos: $procesos);

    expect(collect($resultados)->pluck('estado')->sort()->values()->all())
        ->toBe([...array_fill(0, $procesos - 1, 401), 429]);
    expect(Cache::store('database')->get('acceso:intentos:'.hash('sha256', $username)))
        ->toMatchArray(['intentos_fallidos' => $procesos]);
});

it('hace esperar el login mientras otro intento tiene el bloqueo de ese usuario', function (bool $existe) {
    $username = $existe ? usuarioParaLoginConcurrente()->username : 'no-existe-'.Str::lower(Str::random(8));
    DB::select("SELECT pg_advisory_lock(hashtext('login:' || ?))", [$username]);

    try {
        $proceso = Process::path(base_path())
            ->env(entornoDeLoginConcurrente(maxIntentos: 5))
            ->timeout(180)
            ->start([PHP_BINARY, 'tests/Concurrencia/fixtures/intentar-login.php', $username, PIN_INCORRECTO, '-']);

        $limite = microtime(true) + 120;
        while (! alguienEsperaMiBloqueoConsultivo() && $proceso->running() && microtime(true) < $limite) {
            usleep(5000);
        }
        $esperaba = alguienEsperaMiBloqueoConsultivo();
    } finally {
        DB::select("SELECT pg_advisory_unlock(hashtext('login:' || ?))", [$username]);
    }

    $resultado = $proceso->wait();

    expect($esperaba)->toBeTrue('El login no esperó el bloqueo consultivo de su usuario.');
    expect($resultado->successful())->toBeTrue($resultado->errorOutput());
    expect(json_decode(trim($resultado->output()), true, flags: JSON_THROW_ON_ERROR))
        ->estado->toBe(401);
})->with([
    'usuario real' => [true],
    'usuario inexistente' => [false],
]);

it('tarda lo mismo con un usuario real que con uno inexistente cuando llegan 8 intentos a la vez', function () {
    $procesos = 8;
    $usuario = usuarioParaLoginConcurrente();
    $inexistente = 'no-existe-'.Str::lower(Str::random(8));

    $real = collect(loginsFallidosSimultaneos($usuario->username, $procesos, maxIntentos: 100))->avg('ms');
    $sinUsuario = collect(loginsFallidosSimultaneos($inexistente, $procesos, maxIntentos: 100))->avg('ms');

    // Con el bloqueo, los dos caminos se atienden de uno en uno: el promedio es parecido. Sin él, el
    // inexistente atiende los 8 en paralelo y su promedio es varias veces menor.
    expect($real / $sinUsuario)->toBeGreaterThan(2 / 3)->toBeLessThan(3 / 2);
});
