<?php

use App\Models\Concurso;
use App\Models\Estilo;
use App\Models\Pareja;
use App\Models\Tarjeta;
use App\Models\User;
use Illuminate\Process\Pool;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

/*
 * AGENTS.md §10: varias altas simultáneas con la misma tarjeta; solo una gana. Procesos PHP en
 * paralelo, cada uno con su conexión, sincronizados con una barrera (como GenerarFolioConcurrenteTest).
 * RegistrarPareja bloquea la fila de la tarjeta (FOR UPDATE) y el índice único parcial de la tarjeta
 * activa es la última defensa.
 *
 * Los procesos hijos solo ven datos confirmados, así que la prueba los confirma. Sus filas se quedan
 * en la base de pruebas hasta el siguiente migrate:fresh: la bitácora es solo de inserción y apunta al
 * concurso, así que ni ella ni el concurso se pueden borrar.
 */

it('asigna la tarjeta a una sola pareja cuando 6 capturan el mismo número a la vez', function () {
    $procesos = 6;
    $mesas = mesasDeUnConcurso2027();
    $concurso = Concurso::query()->findOrFail($mesas['juvenil']->concurso_id);
    Estilo::factory()->create(['concurso_id' => $concurso->id, 'clave' => 'huasteco', 'nombre' => 'Huasteco']);
    $tarjeta = Tarjeta::factory()->create(['concurso_id' => $concurso->id, 'numero' => 251, 'mesa_id' => $mesas['juvenil']->id]);
    $capturador = User::factory()->capturador($mesas['juvenil'])->create();
    $barrera = sys_get_temp_dir().'/altas-'.bin2hex(random_bytes(6));
    File::ensureDirectoryExists($barrera);

    try {
        $pool = Process::pool(function (Pool $pool) use ($procesos, $capturador, $barrera) {
            foreach (range(1, $procesos) as $proceso) {
                $pool->path(base_path())
                    ->env(['APP_ENV' => 'testing', 'DB_DATABASE' => DB::connection()->getDatabaseName()])
                    ->timeout(180)
                    ->command([PHP_BINARY, 'tests/Concurrencia/fixtures/registrar-pareja.php', (string) $capturador->id, '251', $barrera]);
            }
        })->start();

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

    $respuestas = [];
    foreach ($resultados->collect() as $resultado) {
        expect($resultado->successful())->toBeTrue($resultado->errorOutput());
        $respuestas[] = trim($resultado->output());
    }
    sort($respuestas);

    expect($listos)->toBe($procesos)
        ->and($respuestas)->toBe(['ok', ...array_fill(0, $procesos - 1, 'tarjeta_ocupada')])
        ->and(Pareja::query()->where('tarjeta_id', $tarjeta->id)->count())->toBe(1);
});
