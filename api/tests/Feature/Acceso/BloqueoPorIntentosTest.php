<?php

use App\Enums\Rol;
use App\Models\User;
use Illuminate\Support\Sleep;

/*
 * Bloqueo por intentos fallidos (users.intentos_fallidos y users.bloqueado_hasta): 429
 * acceso_bloqueado tras LOGIN_MAX_INTENTOS fallos seguidos, durante LOGIN_BLOQUEO_MINUTOS.
 */

beforeEach(function () {
    Sleep::fake();
    // El límite por IP se prueba aparte (LimitesPorDispositivoTest); aquí no debe interferir.
    config(['acceso.max_intentos' => 5, 'acceso.bloqueo_minutos' => 15, 'acceso.login_por_minuto' => 100]);
    $this->travelTo('2027-02-05 10:00:00');
    $this->usuario = usuarioConRol(Rol::Capturador, ['username' => 'cap-adulto', 'password' => PIN_CORRECTO]);
});

/**
 * Falla el login $veces seguidas con el usuario dado.
 */
function fallarLogin(string $username, int $veces): void
{
    foreach (range(1, $veces) as $intento) {
        intentarLogin($username, PIN_INCORRECTO)->assertUnauthorized();
    }
}

it('bloquea al usuario 15 minutos al quinto PIN incorrecto seguido', function () {
    fallarLogin('cap-adulto', 4);

    $response = intentarLogin('cap-adulto', PIN_INCORRECTO);

    $response->assertTooManyRequests()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertHeader('Retry-After', '900')
        ->assertExactJson([
            'type' => 'about:blank',
            'title' => 'Acceso bloqueado',
            'status' => 429,
            'detail' => 'Demasiados intentos fallidos. Intenta de nuevo en 15 minutos.',
            'codigo' => 'acceso_bloqueado',
        ]);
    $usuario = $this->usuario->fresh();
    expect($usuario?->intentos_fallidos)->toBe(5)
        ->and($usuario?->bloqueado_hasta?->toIso8601ZuluString())->toBe('2027-02-05T10:15:00Z');
});

it('rechaza con 429 el PIN correcto mientras dura el bloqueo, sin contarlo', function () {
    fallarLogin('cap-adulto', 4);
    intentarLogin('cap-adulto', PIN_INCORRECTO)->assertTooManyRequests();
    $this->travel(14)->minutes();

    $response = intentarLogin('cap-adulto', PIN_CORRECTO);

    $response->assertTooManyRequests()
        ->assertHeader('Retry-After', '60')
        ->assertJson(['codigo' => 'acceso_bloqueado', 'detail' => 'Demasiados intentos fallidos. Intenta de nuevo en 1 minuto.']);
    expect($this->usuario->fresh()?->intentos_fallidos)->toBe(5)
        ->and($this->usuario->tokens()->count())->toBe(0);
});

it('desbloquea al vencer el plazo: el PIN correcto entra y el contador vuelve a cero', function () {
    fallarLogin('cap-adulto', 4);
    intentarLogin('cap-adulto', PIN_INCORRECTO)->assertTooManyRequests();
    $this->travel(15)->minutes();

    $response = intentarLogin('cap-adulto', PIN_CORRECTO);

    $response->assertOk();
    $usuario = $this->usuario->fresh();
    expect($usuario?->intentos_fallidos)->toBe(0)
        ->and($usuario?->bloqueado_hasta)->toBeNull();
});

it('cuenta desde uno un PIN incorrecto después de que venció el bloqueo', function () {
    fallarLogin('cap-adulto', 4);
    intentarLogin('cap-adulto', PIN_INCORRECTO)->assertTooManyRequests();
    $this->travel(15)->minutes();

    $response = intentarLogin('cap-adulto', PIN_INCORRECTO);

    $response->assertUnauthorized();
    expect($this->usuario->fresh()?->intentos_fallidos)->toBe(1);
});

it('reinicia el contador al entrar bien', function () {
    fallarLogin('cap-adulto', 4);
    intentarLogin('cap-adulto', PIN_CORRECTO)->assertOk();

    fallarLogin('cap-adulto', 4);

    expect($this->usuario->fresh()?->intentos_fallidos)->toBe(4)
        ->and($this->usuario->fresh()?->bloqueado_hasta)->toBeNull();
});

it('bloquea también a un usuario inactivo, como a cualquier otro', function () {
    User::factory()->inactivo()->create(['username' => 'baja', 'password' => PIN_CORRECTO]);
    foreach (range(1, 4) as $intento) {
        intentarLogin('baja', PIN_CORRECTO)->assertUnauthorized();
    }

    $response = intentarLogin('baja', PIN_CORRECTO);

    $response->assertTooManyRequests()->assertJson(['codigo' => 'acceso_bloqueado']);
});

it('bloquea igual a un usuario que no existe, para no revelar cuáles existen', function () {
    fallarLogin('cap-adulto', 4);
    fallarLogin('no-existe', 4);

    $existente = intentarLogin('cap-adulto', PIN_INCORRECTO);
    $inexistente = intentarLogin('no-existe', PIN_INCORRECTO);

    $inexistente->assertTooManyRequests()
        ->assertHeader('Retry-After', $existente->headers->get('Retry-After'))
        ->assertExactJson($existente->json());
});

it('sigue respondiendo 429 a un usuario inexistente bloqueado y lo libera al vencer el plazo', function () {
    fallarLogin('no-existe', 4);
    intentarLogin('no-existe', PIN_INCORRECTO)->assertTooManyRequests();

    $this->travel(10)->minutes();
    intentarLogin('no-existe', PIN_INCORRECTO)->assertTooManyRequests()->assertHeader('Retry-After', '300');

    $this->travel(5)->minutes();
    intentarLogin('no-existe', PIN_INCORRECTO)->assertUnauthorized();
});

it('lee LOGIN_MAX_INTENTOS y LOGIN_BLOQUEO_MINUTOS, con 5 y 15 si están vacías o en cero', function (?string $valor, int $intentos, int $minutos) {
    $config = conVariableDeEntorno('LOGIN_MAX_INTENTOS', $valor, fn () => conVariableDeEntorno(
        'LOGIN_BLOQUEO_MINUTOS',
        $valor,
        fn () => require config_path('acceso.php'),
    ));

    expect($config['max_intentos'])->toBe($intentos)
        ->and($config['bloqueo_minutos'])->toBe($minutos);
})->with([
    'definidas' => ['3', 3, 3],
    'vacías' => ['', 5, 15],
    'en cero' => ['0', 5, 15],
    'sin definir' => [null, 5, 15],
]);

it('devuelve el acceso de punta a punta: bloqueo, usuarios:desbloquear y login 200 antes de los 15 minutos', function () {
    usuarioConRol(Rol::EncargadoEvento, ['username' => 'encargado']);
    fallarLogin('cap-adulto', 4);
    intentarLogin('cap-adulto', PIN_INCORRECTO)->assertTooManyRequests();
    intentarLogin('cap-adulto', PIN_CORRECTO)->assertTooManyRequests();

    $this->artisan('usuarios:desbloquear', ['username' => 'cap-adulto', '--quien' => 'encargado', '--motivo' => 'Confirmó su identidad'])
        ->assertSuccessful();
    $response = intentarLogin('cap-adulto', PIN_CORRECTO);

    $response->assertOk()->assertJsonPath('data.usuario.username', 'cap-adulto');
    expect($this->usuario->refresh())
        ->intentos_fallidos->toBe(0)
        ->bloqueado_hasta->toBeNull();
});
