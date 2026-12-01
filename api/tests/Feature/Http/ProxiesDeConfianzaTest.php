<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
 * request()->ip() debe ser la IP del dispositivo: los límites de peticiones y la bitácora la usan.
 * Laravel solo confía en X-Forwarded-For si la petición llega desde la red de Docker
 * (TRUSTED_PROXIES); un dispositivo de la red local no puede inventar su IP con ese encabezado.
 */

beforeEach(function () {
    Route::get('/api/v1/prueba-ip', fn (Request $request) => ['ip' => $request->ip()]);
    config(['trustedproxy.proxies' => '172.30.0.0/24']);
});

it('toma la IP del dispositivo de X-Forwarded-For cuando la petición llega del proxy en la red de Docker', function () {
    $response = $this->withServerVariables(['REMOTE_ADDR' => '172.30.0.3'])
        ->withHeader('X-Forwarded-For', '192.168.1.21')
        ->getJson('/api/v1/prueba-ip');

    $response->assertExactJson(['ip' => '192.168.1.21']);
});

it('ignora el X-Forwarded-For que manda un dispositivo fuera de la red de Docker', function () {
    $response = $this->withServerVariables(['REMOTE_ADDR' => '192.168.1.21'])
        ->withHeader('X-Forwarded-For', '10.9.9.9')
        ->getJson('/api/v1/prueba-ip');

    $response->assertExactJson(['ip' => '192.168.1.21']);
});

it('no confía en ningún proxy si TRUSTED_PROXIES está vacía o sin definir', function (?string $valor) {
    config(['trustedproxy' => conVariableDeEntorno('TRUSTED_PROXIES', $valor, fn () => require config_path('trustedproxy.php'))]);

    $response = $this->withServerVariables(['REMOTE_ADDR' => '172.30.0.3'])
        ->withHeader('X-Forwarded-For', '192.168.1.21')
        ->getJson('/api/v1/prueba-ip');

    $response->assertExactJson(['ip' => '172.30.0.3']);
})->with([
    'vacía' => [''],
    'sin definir' => [null],
]);
