<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| Las pruebas de Feature arrancan Laravel y usan RefreshDatabase contra PostgreSQL
| (base huapango_test, ver phpunit.xml).
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Funciones de apoyo
|--------------------------------------------------------------------------
*/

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
