<?php

use App\Enums\Rol;
use App\Models\Mesa;
use App\Models\User;
use Carbon\CarbonInterval;
use Illuminate\Support\Sleep;
use Laravel\Sanctum\PersonalAccessToken;

/*
 * POST /api/v1/auth/login (docs/API.md §3, "Acceso"). Sleep::fake(): el tiempo mínimo de los
 * fallos (Timebox) no espera de verdad en las pruebas.
 */

beforeEach(function () {
    Sleep::fake();
});

it('inicia sesión y devuelve un token del dispositivo con las habilidades del capturador y su mesa', function () {
    $this->travelTo('2027-02-05 10:00:00');
    $mesa = Mesa::factory()->create(['nombre' => 'Mesa Infantil', 'tarjeta_desde' => 1, 'tarjeta_hasta' => 250]);
    $capturador = User::factory()->capturador($mesa)->create(['username' => 'cap-infantil', 'password' => PIN_CORRECTO]);

    $response = intentarLogin('cap-infantil', PIN_CORRECTO, 'tableta-mesa-1');

    $response->assertOk()
        ->assertJsonPath('data.tipo_token', 'Bearer')
        ->assertJsonPath('data.usuario', [
            'id' => $capturador->id,
            'username' => 'cap-infantil',
            'nombre' => $capturador->nombre,
            'rol' => 'capturador',
            'mesa' => [
                'id' => $mesa->id,
                'nombre' => 'Mesa Infantil',
                'categoria' => ['clave' => $mesa->categoria->clave, 'nombre' => $mesa->categoria->nombre],
                'tarjeta_desde' => 1,
                'tarjeta_hasta' => 250,
            ],
            'habilidades' => ['registro:leer', 'registro:escribir'],
            'dispositivo' => 'tableta-mesa-1',
            'expira_at' => '2027-02-05T22:00:00Z',
        ]);
    $token = PersonalAccessToken::findToken((string) $response->json('data.token'));
    expect($token)->not->toBeNull()
        ->and($token?->tokenable_id)->toBe($capturador->id)
        ->and($token?->name)->toBe('tableta-mesa-1')
        ->and($token?->abilities)->toBe(['registro:leer', 'registro:escribir'])
        ->and($capturador->fresh()?->ultimo_acceso_at?->toIso8601ZuluString())->toBe('2027-02-05T10:00:00Z');
});

it('da a los roles que no son capturador un token sin mesa, con registro:leer solo si consultan parejas', function (Rol $rol, array $habilidades) {
    usuarioConRol($rol, ['username' => 'persona', 'password' => PIN_CORRECTO]);

    $response = intentarLogin('persona', PIN_CORRECTO);

    $response->assertOk()
        ->assertJsonPath('data.usuario.rol', $rol->value)
        ->assertJsonPath('data.usuario.mesa', null)
        ->assertJsonPath('data.usuario.habilidades', $habilidades);
    expect(PersonalAccessToken::findToken((string) $response->json('data.token'))?->abilities)->toBe($habilidades);
})->with([
    'encargado_evento' => [Rol::EncargadoEvento, ['registro:leer']],
    'organizador' => [Rol::Organizador, ['registro:leer']],
    'auditor' => [Rol::Auditor, ['registro:leer']],
    'cobrador' => [Rol::Cobrador, ['registro:leer']],
    'administrador_tecnico' => [Rol::AdministradorTecnico, []],
    'jurado' => [Rol::Jurado, []],
    'maestro_ceremonia' => [Rol::MaestroCeremonia, []],
]);

it('acepta el usuario con mayúsculas o espacios alrededor', function () {
    usuarioConRol(Rol::Auditor, ['username' => 'auditor', 'password' => PIN_CORRECTO]);

    $response = intentarLogin('  Auditor ', PIN_CORRECTO);

    $response->assertOk();
});

it('reemplaza el token anterior del mismo usuario en el mismo dispositivo sin tocar los demás', function () {
    $ana = usuarioConRol(Rol::Capturador, ['username' => 'ana', 'password' => PIN_CORRECTO]);
    $beto = usuarioConRol(Rol::Capturador, ['username' => 'beto']);
    $anaTableta1 = tokenDe($ana, dispositivo: 'tableta-1');
    $anaTableta2 = tokenDe($ana, dispositivo: 'tableta-2');
    $betoTableta1 = tokenDe($beto, dispositivo: 'tableta-1');

    $nuevo = (string) intentarLogin('ana', PIN_CORRECTO, 'tableta-1')->assertOk()->json('data.token');

    expect(PersonalAccessToken::findToken($anaTableta1))->toBeNull()
        ->and(PersonalAccessToken::findToken($nuevo))->not->toBeNull()
        ->and(PersonalAccessToken::findToken($anaTableta2))->not->toBeNull()
        ->and(PersonalAccessToken::findToken($betoTableta1))->not->toBeNull();
});

it('responde 401 credenciales_invalidas a un usuario inactivo aunque el PIN sea correcto', function () {
    User::factory()->inactivo()->create(['username' => 'baja', 'password' => PIN_CORRECTO]);

    $response = intentarLogin('baja', PIN_CORRECTO);

    $response->assertUnauthorized()->assertJson(['codigo' => 'credenciales_invalidas']);
    expect(PersonalAccessToken::query()->count())->toBe(0);
});

it('responde lo mismo a un usuario inexistente, a uno inactivo y a un PIN incorrecto', function () {
    usuarioConRol(Rol::Auditor, ['username' => 'auditor', 'password' => PIN_CORRECTO]);
    User::factory()->inactivo()->create(['username' => 'baja', 'password' => PIN_CORRECTO]);

    $pinIncorrecto = intentarLogin('auditor', PIN_INCORRECTO);
    $inexistente = intentarLogin('no-existe', PIN_INCORRECTO);
    $inactivo = intentarLogin('baja', PIN_CORRECTO);

    $esperado = [
        'type' => 'about:blank',
        'title' => 'Credenciales inválidas',
        'status' => 401,
        'detail' => 'Usuario o PIN incorrectos.',
        'codigo' => 'credenciales_invalidas',
    ];
    $pinIncorrecto->assertUnauthorized()->assertExactJson($esperado);
    $inexistente->assertUnauthorized()->assertExactJson($esperado);
    $inactivo->assertUnauthorized()->assertExactJson($esperado);
});

it('alarga al mismo tiempo mínimo la respuesta de un usuario inexistente y la de un PIN incorrecto', function () {
    config(['acceso.tiempo_minimo_fallo_ms' => 500]);
    usuarioConRol(Rol::Auditor, ['username' => 'auditor', 'password' => PIN_CORRECTO]);
    $dormido = 0.0;
    Sleep::whenFakingSleep(function (CarbonInterval $duracion) use (&$dormido) {
        $dormido += $duracion->totalMicroseconds;
    });
    $medir = function (string $username) use (&$dormido): array {
        $dormido = 0.0;
        $inicio = hrtime(true);
        intentarLogin($username, PIN_INCORRECTO)->assertUnauthorized();

        return ['dormido' => $dormido, 'total' => (hrtime(true) - $inicio) / 1_000 + $dormido];
    };

    $pinIncorrecto = $medir('auditor');
    $inexistente = $medir('no-existe');

    expect($pinIncorrecto['dormido'])->toBeGreaterThan(0)
        ->and($inexistente['dormido'])->toBeGreaterThan(0)
        ->and($pinIncorrecto['total'])->toBeGreaterThanOrEqual(500_000)
        ->and($inexistente['total'])->toBeGreaterThanOrEqual(500_000);
});

it('no alarga la respuesta de un login correcto', function () {
    usuarioConRol(Rol::Auditor, ['username' => 'auditor', 'password' => PIN_CORRECTO]);

    intentarLogin('auditor', PIN_CORRECTO)->assertOk();

    Sleep::assertNeverSlept();
});

it('responde 422 con mensajes en español si faltan los datos', function () {
    $response = $this->postJson('/api/v1/auth/login', []);

    $response->assertUnprocessable()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJson([
            'codigo' => 'validacion',
            'errores' => [
                'username' => ['Escribe tu usuario.'],
                'pin' => ['Escribe tu PIN.'],
                'device_name' => ['Falta el nombre del dispositivo.'],
            ],
        ]);
});

it('responde 422 sin contar un intento si el PIN no es texto de 6 dígitos', function (mixed $pin, string $mensaje) {
    $usuario = usuarioConRol(Rol::Auditor, ['username' => 'auditor', 'password' => PIN_CORRECTO]);

    $response = $this->postJson('/api/v1/auth/login', ['username' => 'auditor', 'pin' => $pin, 'device_name' => 'tableta']);

    $response->assertUnprocessable()->assertJsonPath('errores.pin', [$mensaje]);
    expect($usuario->fresh()?->intentos_fallidos)->toBe(0);
})->with([
    'número en vez de texto' => [482915, 'El PIN debe ser texto de 6 dígitos (por ejemplo "012345").'],
    'cinco dígitos' => ['48291', 'El PIN debe tener exactamente 6 dígitos.'],
    'siete dígitos' => ['4829150', 'El PIN debe tener exactamente 6 dígitos.'],
    'con una letra' => ['48a915', 'El PIN debe tener exactamente 6 dígitos.'],
    'con dígitos no ASCII' => ['٤٨٢٩١٥', 'El PIN debe tener exactamente 6 dígitos.'],
]);

it('responde 422 si el nombre del dispositivo trae caracteres fuera de letras sin acentos, números, espacios, punto y guiones', function (string $dispositivo) {
    $response = intentarLogin('auditor', PIN_CORRECTO, $dispositivo);

    $response->assertUnprocessable()->assertJsonPath('errores.device_name', [
        'El nombre del dispositivo solo puede tener letras sin acentos, números, espacios, punto, guion y guion bajo.',
    ]);
})->with([
    'caracteres de control' => ["tableta\x1b[31m"],
    'salto de línea' => ["tableta\n1"],
    'acentos y eñe' => ['tableta-niños'],
    'diagonal' => ['tableta/1'],
    'comillas' => ['tableta "1"'],
    'emoji' => ['tableta 📱'],
]);

it('responde con Cache-Control: no-store en el login, también cuando falla', function (Closure $intentar) {
    usuarioConRol(Rol::Auditor, ['username' => 'auditor', 'password' => PIN_CORRECTO]);

    $response = $intentar();

    expect($response->headers->get('Cache-Control'))->toContain('no-store');
})->with([
    '200 sesión iniciada' => [fn () => intentarLogin('auditor', PIN_CORRECTO)->assertOk()],
    '401 credenciales inválidas' => [fn () => intentarLogin('auditor', PIN_INCORRECTO)->assertUnauthorized()],
    '422 datos inválidos' => [fn () => intentarLogin('auditor', '123')->assertUnprocessable()],
    '429 límite de peticiones' => [function () {
        config(['acceso.login_por_minuto' => 1]);
        intentarLogin('auditor', PIN_INCORRECTO);

        return intentarLogin('auditor', PIN_INCORRECTO)->assertTooManyRequests();
    }],
]);

it('acepta un nombre de dispositivo con letras, números, espacios, punto, guion y guion bajo', function () {
    usuarioConRol(Rol::Auditor, ['username' => 'auditor', 'password' => PIN_CORRECTO]);

    $response = intentarLogin('auditor', PIN_CORRECTO, 'Tableta Mesa_1.infantil-2');

    $response->assertOk()->assertJsonPath('data.usuario.dispositivo', 'Tableta Mesa_1.infantil-2');
});
