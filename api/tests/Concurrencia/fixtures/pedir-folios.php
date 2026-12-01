<?php

declare(strict_types=1);

/*
 * Proceso hijo de tests/Concurrencia/GenerarFolioConcurrenteTest.php.
 *
 * Arranca Laravel (con su propia conexión a PostgreSQL), avisa que está listo (crea
 * <barrera>/listo-<pid>), espera la señal de salida (<barrera>/go) para que todos los procesos pidan
 * folios a la vez e imprime un folio por línea.
 *
 * Uso: php pedir-folios.php <concurso_id> <cantidad> <directorio de la barrera>
 */

use App\Actions\Inscripcion\GenerarFolio;
use App\Models\Concurso;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../../../vendor/autoload.php';

$app = require __DIR__.'/../../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$baseDeDatos = (string) config('database.connections.'.config('database.default').'.database');

if (! str_ends_with($baseDeDatos, '_test')) {
    fwrite(STDERR, "Solo se ejecuta contra una base *_test (actual: {$baseDeDatos}).\n");
    exit(1);
}

[, $concursoId, $cantidad, $barrera] = $argv;

$concurso = Concurso::query()->findOrFail((int) $concursoId);
$generar = $app->make(GenerarFolio::class);

touch($barrera.'/listo-'.getmypid());

$limite = microtime(true) + 60;
while (! file_exists($barrera.'/go')) {
    if (microtime(true) > $limite) {
        fwrite(STDERR, "No llegó la señal de salida en 60 s.\n");
        exit(2);
    }
    usleep(500);
}

for ($i = 0; $i < (int) $cantidad; $i++) {
    echo $generar->handle($concurso), PHP_EOL;
}
