<?php

use App\Enums\EventoAcceso;
use App\Enums\Rol;
use App\Models\Bitacora;
use Illuminate\Support\Sleep;

/*
 * Los límites de peticiones y la bitácora usan la IP de cada dispositivo, nunca la del contenedor
 * del proxy: dos tabletas no comparten límite. Nginx entrega la IP en REMOTE_ADDR; si la petición
 * llega de la red de Docker, Laravel toma X-Forwarded-For (que Nginx reescribe).
 *
 * El login tiene dos límites: por IP y usuario (10 por minuto) y por IP con cualquier usuario (60).
 */

beforeEach(function () {
    Sleep::fake();
    config(['trustedproxy.proxies' => '172.30.0.0/24']);
});

it('limita /auth/login por IP y usuario sin frenar a otro usuario ni a otro dispositivo', function () {
    config(['acceso.login_por_minuto' => 3, 'acceso.login_por_minuto_ip' => 100]);
    foreach (range(1, 3) as $intento) {
        intentarLogin('Nadie', PIN_INCORRECTO, ip: '192.168.1.21')->assertUnauthorized();
    }

    $mismoUsuario = intentarLogin(' nadie ', PIN_INCORRECTO, ip: '192.168.1.21');
    $otroUsuario = intentarLogin('otro', PIN_INCORRECTO, ip: '192.168.1.21');
    $otraTableta = intentarLogin('nadie', PIN_INCORRECTO, ip: '192.168.1.22');

    $mismoUsuario->assertTooManyRequests()->assertHeader('Retry-After')->assertJson(['codigo' => 'demasiadas_peticiones']);
    $otroUsuario->assertUnauthorized()->assertJson(['codigo' => 'credenciales_invalidas']);
    $otraTableta->assertUnauthorized()->assertJson(['codigo' => 'credenciales_invalidas']);
});

it('limita /auth/login por IP con un tope propio aunque cada intento use otro usuario', function () {
    config(['acceso.login_por_minuto' => 100, 'acceso.login_por_minuto_ip' => 3]);
    foreach (range(1, 3) as $intento) {
        intentarLogin("nadie-{$intento}", PIN_INCORRECTO, ip: '192.168.1.21')->assertUnauthorized();
    }

    $mismaTableta = intentarLogin('nadie-4', PIN_INCORRECTO, ip: '192.168.1.21');
    $otraTableta = intentarLogin('nadie-5', PIN_INCORRECTO, ip: '192.168.1.22');

    $mismaTableta->assertTooManyRequests()->assertHeader('Retry-After')->assertJson(['codigo' => 'demasiadas_peticiones']);
    $otraTableta->assertUnauthorized()->assertJson(['codigo' => 'credenciales_invalidas']);
});

it('toma 10 por IP y usuario y 60 por IP si las variables están vacías o valen 0', function (?string $valor) {
    $config = conVariableDeEntorno('LOGIN_LIMITE_POR_MINUTO', $valor, fn () => conVariableDeEntorno(
        'LOGIN_LIMITE_POR_MINUTO_IP', $valor, fn () => require config_path('acceso.php'),
    ));

    expect($config)
        ->login_por_minuto->toBe(10)
        ->login_por_minuto_ip->toBe(60);
})->with([
    'sin definir' => [null],
    'vacías' => [''],
    'cero' => ['0'],
]);

it('cuenta el límite del login por la IP del dispositivo aunque todas lleguen por el mismo proxy', function () {
    config(['acceso.login_por_minuto' => 1]);
    $porElProxy = fn (string $dispositivo) => $this->withServerVariables(['REMOTE_ADDR' => '172.30.0.5'])
        ->withHeader('X-Forwarded-For', $dispositivo)
        ->postJson('/api/v1/auth/login', ['username' => 'nadie', 'pin' => PIN_INCORRECTO, 'device_name' => 'tableta']);

    $porElProxy('192.168.1.21')->assertUnauthorized();
    $porElProxy('192.168.1.22')->assertUnauthorized();
    $porElProxy('192.168.1.21')->assertTooManyRequests();
});

it('guarda en la bitácora la IP de cada dispositivo', function () {
    usuarioConRol(Rol::Auditor, ['username' => 'auditor', 'password' => PIN_CORRECTO]);

    intentarLogin('auditor', PIN_CORRECTO, 'tableta-1', '192.168.1.21')->assertOk();
    intentarLogin('auditor', PIN_INCORRECTO, 'tableta-2', '192.168.1.22')->assertUnauthorized();

    expect(Bitacora::query()->orderBy('id')->get(['accion', 'ip', 'dispositivo'])->toArray())->toBe([
        ['accion' => EventoAcceso::LoginExitoso->value, 'ip' => '192.168.1.21', 'dispositivo' => 'tableta-1'],
        ['accion' => EventoAcceso::LoginFallido->value, 'ip' => '192.168.1.22', 'dispositivo' => 'tableta-2'],
    ]);
});

it('limita el resto del API por usuario, no por IP', function () {
    config(['acceso.api_por_minuto' => 2]);
    $tokenAna = tokenDe(usuarioConRol(Rol::Auditor));
    $tokenBeto = tokenDe(usuarioConRol(Rol::Auditor));
    $me = function (string $token) {
        $this->app['auth']->forgetGuards();

        return $this->withServerVariables(['REMOTE_ADDR' => '192.168.1.21'])->withToken($token)->getJson('/api/v1/auth/me');
    };

    $me($tokenAna)->assertOk();
    $me($tokenAna)->assertOk();
    $me($tokenAna)->assertTooManyRequests()->assertJson(['codigo' => 'demasiadas_peticiones']);
    $me($tokenBeto)->assertOk();
});
