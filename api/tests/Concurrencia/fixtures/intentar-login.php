<?php

declare(strict_types=1);

/*
 * Proceso hijo de tests/Concurrencia/IniciarSesionConcurrenteTest.php.
 *
 * Arranca Laravel (con su propia conexión a PostgreSQL) y calienta los dos caminos del login con
 * un intento fallido de un usuario inexistente propio y, si se indica, otro de un usuario real de
 * calentamiento. Así las clases, la conexión y el hash señuelo ya están cargados y la medición es
 * solo la del intento que importa: sin calentar el camino del usuario real, su primer intento
 * carga clases dentro de la sección crítica y tarda más que el del inexistente. Si recibe un
 * directorio de barrera, avisa que está listo (<barrera>/listo-<pid>) y espera la señal
 * (<barrera>/go); con "-" intenta de inmediato.
 *
 * Imprime una línea JSON: {"estado": 401|429|200, "ms": duración de IniciarSesion::handle()}.
 *
 * El tiempo mínimo de los fallos (Timebox) se pone en 0: se aplica después de confirmar la
 * transacción, así que no cambia la cuenta ni el bloqueo, y quitarlo deja medir solo la sección
 * crítica. El resto de la configuración llega por variables de entorno (CACHE_STORE,
 * BCRYPT_ROUNDS, LOGIN_MAX_INTENTOS).
 *
 * Uso: php intentar-login.php <username> <pin> <directorio de la barrera o -> [<usuario real de calentamiento>]
 */

use App\Actions\Acceso\IniciarSesion;
use App\Exceptions\ProblemaHttp;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../../../vendor/autoload.php';

$app = require __DIR__.'/../../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$baseDeDatos = (string) config('database.connections.'.config('database.default').'.database');

if (! str_ends_with($baseDeDatos, '_test')) {
    fwrite(STDERR, "Solo se ejecuta contra una base *_test (actual: {$baseDeDatos}).\n");
    exit(1);
}

[, $username, $pin, $barrera] = $argv;
$calentamientoReal = $argv[4] ?? null;

config(['acceso.tiempo_minimo_fallo_ms' => 0]);

/**
 * @return array{estado: int, ms: float}
 */
$intentar = static function (string $username, string $pin) use ($app): array {
    $iniciarSesion = $app->make(IniciarSesion::class);
    $inicio = hrtime(true);

    try {
        $iniciarSesion->handle($username, $pin, 'concurrencia', '127.0.0.1');
        $estado = 200;
    } catch (ProblemaHttp $problema) {
        $estado = $problema->getStatusCode();
    }

    return ['estado' => $estado, 'ms' => (hrtime(true) - $inicio) / 1_000_000];
};

$intentar('calentamiento-'.getmypid(), $pin);

if ($calentamientoReal !== null) {
    $intentar($calentamientoReal, $pin);
}

if ($barrera !== '-') {
    touch($barrera.'/listo-'.getmypid());

    $limite = microtime(true) + 90;
    while (! file_exists($barrera.'/go')) {
        if (microtime(true) > $limite) {
            fwrite(STDERR, "No llegó la señal de salida en 90 s.\n");
            exit(2);
        }
        usleep(500);
    }
}

echo json_encode($intentar($username, $pin), JSON_THROW_ON_ERROR), PHP_EOL;
