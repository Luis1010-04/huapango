<?php

use App\Models\Concurso;
use Illuminate\Process\Pool;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

/*
 * Concurrencia real: varios procesos PHP, cada uno con su conexión a PostgreSQL, piden folios al
 * mismo tiempo. Si GenerarFolio no fuera atómico, dos procesos leerían el mismo valor del contador
 * y repetirían folio.
 *
 * Sincronización con una barrera: cada hijo arranca Laravel, crea <barrera>/listo-<pid> y espera
 * <barrera>/go. La prueba da la señal cuando todos están listos, así piden a la vez sin importar
 * cuánto tarde cada uno en arrancar (en Docker sobre C:\ puede tardar varios segundos).
 *
 * Usa DatabaseTruncation (ver tests/Pest.php): los procesos hijos solo ven datos confirmados.
 * DatabaseTruncation limpia ANTES de cada prueba; aquí además se limpia DESPUÉS, para no dejar
 * datos confirmados a otras suites que corran en el mismo proceso.
 */

afterEach(function () {
    $this->truncateTablesForAllConnections();
});

it('no repite folios cuando 10 procesos piden 100 a la vez', function () {
    $procesos = 10;
    $foliosPorProceso = 10;
    $concurso = Concurso::factory()->create(['clave' => 'NF27']);
    $barrera = sys_get_temp_dir().'/folios-'.bin2hex(random_bytes(6));
    File::ensureDirectoryExists($barrera);

    try {
        $pool = Process::pool(function (Pool $pool) use ($procesos, $foliosPorProceso, $concurso, $barrera) {
            foreach (range(1, $procesos) as $proceso) {
                $pool->path(base_path())
                    ->env(['APP_ENV' => 'testing', 'DB_DATABASE' => DB::connection()->getDatabaseName()])
                    ->timeout(90)
                    ->command([PHP_BINARY, 'tests/Concurrencia/fixtures/pedir-folios.php', (string) $concurso->id, (string) $foliosPorProceso, $barrera]);
            }
        })->start();

        // Espera a que todos estén listos (o a que alguno termine antes, por error).
        $limite = microtime(true) + 60;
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

    $folios = [];
    foreach ($resultados->collect() as $resultado) {
        expect($resultado->successful())->toBeTrue($resultado->errorOutput());
        array_push($folios, ...array_filter(explode("\n", trim($resultado->output()))));
    }
    sort($folios);

    $esperados = array_map(fn (int $numero) => sprintf('NF27-%05d', $numero), range(1, $procesos * $foliosPorProceso));

    expect($listos)->toBe($procesos)
        ->and($folios)->toBe($esperados)
        ->and((int) DB::table('contadores')->where('concurso_id', $concurso->id)->value('valor'))->toBe(100);
});
