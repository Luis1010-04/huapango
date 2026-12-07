<?php

declare(strict_types=1);

/*
 * Proceso hijo de tests/Concurrencia/RegistrarParejaConcurrenteTest.php.
 *
 * Arranca Laravel (con su propia conexión a PostgreSQL), avisa que está listo (<barrera>/listo-<pid>),
 * espera la señal (<barrera>/go) e intenta registrar una pareja con el número de tarjeta dado.
 * Imprime "ok" si la registró o el código del problema (por ejemplo, tarjeta_ocupada).
 *
 * Uso: php registrar-pareja.php <capturador_id> <numero_tarjeta> <directorio de la barrera>
 */

use App\Actions\Inscripcion\DatosAltaPareja;
use App\Actions\Inscripcion\DatosIntegrante;
use App\Actions\Inscripcion\RegistrarPareja;
use App\Exceptions\ProblemaHttp;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../../../vendor/autoload.php';

$app = require __DIR__.'/../../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$baseDeDatos = (string) config('database.connections.'.config('database.default').'.database');

if (! str_ends_with($baseDeDatos, '_test')) {
    fwrite(STDERR, "Solo se ejecuta contra una base *_test (actual: {$baseDeDatos}).\n");
    exit(1);
}

[, $capturadorId, $numeroTarjeta, $barrera] = $argv;

$capturador = User::query()->findOrFail((int) $capturadorId);
$registrar = $app->make(RegistrarPareja::class);
$pid = getmypid();
$integrante = static fn (string $nombres, int $edad): DatosIntegrante => new DatosIntegrante(
    $nombres, 'Concurrencia', null, $edad, true, true, false, true, false, true,
);
$datos = new DatosAltaPareja(
    estilo: 'huasteco',
    integrantes: [$integrante("Ana {$pid}", 15), $integrante("Luis {$pid}", 16)],
    municipio: 'Huejutla de Reyes',
    grupo: null,
    telefono: null,
    observaciones: null,
    numeroTarjeta: (int) $numeroTarjeta,
    categoriaManual: null,
    categoriaObservacion: null,
);

touch($barrera.'/listo-'.$pid);

$limite = microtime(true) + 90;
while (! file_exists($barrera.'/go')) {
    if (microtime(true) > $limite) {
        fwrite(STDERR, "No llegó la señal de salida en 90 s.\n");
        exit(2);
    }
    usleep(500);
}

try {
    $registrar->handle($capturador, $datos, null, '127.0.0.1', 'concurrencia');
    echo 'ok', PHP_EOL;
} catch (ProblemaHttp $problema) {
    echo $problema->codigo, PHP_EOL;
}
