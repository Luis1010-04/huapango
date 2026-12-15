<?php

use App\Enums\Rol;
use App\Models\Categoria;
use App\Models\Concurso;
use App\Models\Mesa;
use App\Models\Tarjeta;
use App\Models\User;
use Illuminate\Testing\TestResponse;

/*
 * POST /api/v1/parejas/previsualizacion (docs/API.md §3 y §4): solo el capturador, con
 * inscripciones.crear y la habilidad registro:escribir. Calcula la categoría con las del concurso de
 * su mesa y no guarda nada. El concurso de prueba lo arma mesasDeUnConcurso2027() (tests/Pest.php).
 */

/**
 * POST /parejas/previsualizacion con el token del usuario (habilidades de su rol, o las dadas) y, si
 * se indica, el número de tarjeta.
 *
 * @param  list<int>  $edades
 * @param  list<string>|null  $habilidades
 */
function previsualizarPareja(User $usuario, array $edades, ?array $habilidades = null, ?int $numeroTarjeta = null): TestResponse
{
    $cuerpo = ['integrantes' => array_map(fn (int $edad) => ['edad' => $edad], $edades)];

    if ($numeroTarjeta !== null) {
        $cuerpo['numero_tarjeta'] = $numeroTarjeta;
    }

    return test()->withToken(tokenDe($usuario, $habilidades))->postJson('/api/v1/parejas/previsualizacion', $cuerpo);
}

it('da Adulto con aviso si la pareja de 16 y 18 se captura en la mesa Juvenil (CA-02)', function () {
    $capturador = User::factory()->capturador(mesasDeUnConcurso2027()['juvenil'])->create();

    $response = previsualizarPareja($capturador, [16, 18]);

    $response->assertOk()->assertExactJson(['data' => [
        'categoria_sugerida' => ['clave' => 'adulto', 'nombre' => 'Adulto'],
        'promedio_edad' => 17,
        'diferencia_edad' => 2,
        'categoria_mesa' => ['clave' => 'juvenil', 'nombre' => 'Juvenil'],
        'coincide_con_mesa' => false,
        'integrantes' => [
            ['edad' => 16, 'categoria' => ['clave' => 'juvenil', 'nombre' => 'Juvenil'], 'fuera_de_categoria' => true],
            ['edad' => 18, 'categoria' => ['clave' => 'adulto', 'nombre' => 'Adulto'], 'fuera_de_categoria' => false],
        ],
        'avisos' => [
            ['codigo' => 'categoria_del_mayor', 'mensaje' => 'La pareja va en Adulto, la categoría del integrante mayor (el promedio de edad es 17).'],
            ['codigo' => 'categoria_distinta_a_mesa', 'mensaje' => 'Esta pareja corresponde a Adulto, llévala a la mesa Adulto.'],
        ],
    ]]);
});

it('avisa la diferencia de edad sin rechazar y marca al integrante fuera de la categoría (12 y 17)', function () {
    $capturador = User::factory()->capturador(mesasDeUnConcurso2027()['juvenil'])->create();

    $response = previsualizarPareja($capturador, [12, 17]);

    $response->assertOk()
        ->assertJsonPath('data.categoria_sugerida.clave', 'juvenil')
        ->assertJsonPath('data.promedio_edad', 14.5)
        ->assertJsonPath('data.coincide_con_mesa', true)
        ->assertJsonPath('data.integrantes.0.fuera_de_categoria', true)
        ->assertJsonPath('data.integrantes.1.fuera_de_categoria', false)
        ->assertJsonPath('data.avisos', [
            ['codigo' => 'diferencia_edad', 'mensaje' => 'Los integrantes se llevan 5 años; la diferencia máxima es de 4.'],
        ]);
});

it('avisa tarjeta_fuera_de_rango solo si la tarjeta existe y no es del rango de su mesa', function (int $numero, array $avisos) {
    $mesas = mesasDeUnConcurso2027();
    Tarjeta::factory()->deMesa($mesas['infantil'])->create(['numero' => 10]);
    Tarjeta::factory()->deMesa($mesas['juvenil'])->create(['numero' => 251]);
    $capturador = User::factory()->capturador($mesas['juvenil'])->create();

    $response = previsualizarPareja($capturador, [15, 16], numeroTarjeta: $numero);

    $response->assertOk()->assertJsonPath('data.avisos', $avisos);
})->with([
    'de otra mesa' => [10, [[
        'codigo' => 'tarjeta_fuera_de_rango',
        'mensaje' => 'La tarjeta 10 no es del rango de Mesa Juvenil (251 a 500); confirma el número.',
    ]]],
    'de su mesa' => [251, []],
    'que no existe (la valida el alta)' => [999, []],
]);

it('avisa tarjeta_de_reserva si el número cae en la reserva del concurso, sin importar la mesa de la tarjeta', function (int $numero, ?string $mesaDeLaTarjeta) {
    $mesas = mesasDeUnConcurso2027();
    // La reserva crece a 701–800: las tarjetas 701 a 750 conservan la mesa de Adulto.
    $mesas['adulto']->update(['tarjeta_hasta' => 700]);
    Concurso::query()->findOrFail($mesas['adulto']->concurso_id)->update(['reserva_desde' => 701]);
    Tarjeta::factory()->create([
        'concurso_id' => $mesas['adulto']->concurso_id,
        'numero' => $numero,
        'mesa_id' => $mesaDeLaTarjeta === null ? null : $mesas[$mesaDeLaTarjeta]->id,
    ]);
    $capturador = User::factory()->capturador($mesas['adulto'])->create();

    $response = previsualizarPareja($capturador, [30, 31], numeroTarjeta: $numero);

    $response->assertOk()->assertJsonPath('data.avisos', [[
        'codigo' => 'tarjeta_de_reserva',
        'mensaje' => "La tarjeta {$numero} es de la reserva central; toma otra.",
    ]]);
})->with([
    'sin mesa' => [760, null],
    'primera de la reserva, con la mesa de Adulto' => [701, 'adulto'],
    'última de la reserva' => [800, null],
]);

it('responde 422 edad_fuera_de_rango y nombra al integrante menor de la edad mínima', function () {
    $capturador = User::factory()->capturador(mesasDeUnConcurso2027()['infantil'])->create();

    $response = previsualizarPareja($capturador, [8, 5]);

    $response->assertUnprocessable()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertExactJson([
            'type' => 'about:blank',
            'title' => 'Edad fuera de rango',
            'status' => 422,
            'detail' => 'La edad de algún integrante no corresponde a ninguna categoría del concurso.',
            'codigo' => 'edad_fuera_de_rango',
            'errores' => ['integrantes.1.edad' => ['La edad mínima para inscribirse es de 6 años.']],
        ]);
});

it('responde 422 validacion con el mensaje del campo si los datos no tienen el formato', function (array $cuerpo, string $campo, string $mensaje) {
    $capturador = User::factory()->capturador(mesasDeUnConcurso2027()['juvenil'])->create();

    $response = $this->withToken(tokenDe($capturador))->postJson('/api/v1/parejas/previsualizacion', $cuerpo);

    $response->assertUnprocessable()->assertJsonPath('codigo', 'validacion');
    // La clave del campo lleva puntos ("integrantes.1.edad"): se lee tal cual, no como ruta anidada.
    expect($response->json('errores')[$campo][0] ?? null)->toBe($mensaje);
})->with([
    'sin integrantes' => [[], 'integrantes', 'Faltan los integrantes de la pareja.'],
    'un solo integrante' => [['integrantes' => [['edad' => 16]]], 'integrantes', 'La pareja debe tener exactamente 2 integrantes.'],
    'tres integrantes' => [['integrantes' => [['edad' => 16], ['edad' => 17], ['edad' => 18]]], 'integrantes', 'La pareja debe tener exactamente 2 integrantes.'],
    'integrantes como objeto' => [['integrantes' => ['a' => ['edad' => 16], 'b' => ['edad' => 18]]], 'integrantes', 'Los integrantes deben ser una lista.'],
    'integrantes como objeto con claves "0" y "1"' => [['integrantes' => (object) [['edad' => 16], ['edad' => 18]]], 'integrantes', 'Los integrantes deben ser una lista.'],
    'sin edad' => [['integrantes' => [['edad' => 16], []]], 'integrantes.1', 'Faltan los datos del integrante.'],
    'edad nula' => [['integrantes' => [['edad' => 16], ['edad' => null]]], 'integrantes.1.edad', 'Falta la edad del integrante.'],
    'edad como texto' => [['integrantes' => [['edad' => '16'], ['edad' => 18]]], 'integrantes.0.edad', 'La edad debe ser un número entero de años.'],
    'edad con decimales' => [['integrantes' => [['edad' => 16.5], ['edad' => 18]]], 'integrantes.0.edad', 'La edad debe ser un número entero de años.'],
    'edad negativa' => [['integrantes' => [['edad' => -1], ['edad' => 18]]], 'integrantes.0.edad', 'La edad debe estar entre 0 y 120 años.'],
    'edad de 121' => [['integrantes' => [['edad' => 16], ['edad' => 121]]], 'integrantes.1.edad', 'La edad debe estar entre 0 y 120 años.'],
    'tarjeta como texto' => [['integrantes' => [['edad' => 16], ['edad' => 18]], 'numero_tarjeta' => '10'], 'numero_tarjeta', 'El número de tarjeta debe ser un número entero.'],
]);

it('toma las categorías y la diferencia máxima del concurso de su mesa, no de otro', function () {
    mesasDeUnConcurso2027();
    $otro = Concurso::factory()->create(['diferencia_edad_maxima' => 10]);
    $libre = Categoria::factory()->create(['concurso_id' => $otro->id, 'clave' => 'libre', 'nombre' => 'Libre', 'edad_min' => 6, 'edad_max' => null, 'orden' => 1]);
    $mesa = Mesa::factory()->create(['concurso_id' => $otro->id, 'categoria_id' => $libre->id]);
    $capturador = User::factory()->capturador($mesa)->create();

    $response = previsualizarPareja($capturador, [12, 17]);

    $response->assertOk()
        ->assertJsonPath('data.categoria_sugerida.clave', 'libre')
        ->assertJsonPath('data.coincide_con_mesa', true)
        ->assertJsonPath('data.avisos', []);
});

it('ignora las categorías inactivas del concurso', function () {
    $mesas = mesasDeUnConcurso2027();
    Categoria::query()->where('clave', 'infantil')->update(['activo' => false]);
    $capturador = User::factory()->capturador($mesas['juvenil'])->create();

    $response = previsualizarPareja($capturador, [12, 13]);

    $response->assertUnprocessable()
        ->assertJsonPath('codigo', 'edad_fuera_de_rango')
        ->assertJsonPath('errores', ['integrantes.0.edad' => ['La edad mínima para inscribirse es de 13 años.']]);
});

it('no guarda nada: ni parejas, ni integrantes, ni bitácora, ni folios', function () {
    $capturador = User::factory()->capturador(mesasDeUnConcurso2027()['adulto'])->create();

    previsualizarPareja($capturador, [30, 31])->assertOk();

    $this->assertDatabaseCount('parejas', 0);
    $this->assertDatabaseCount('integrantes', 0);
    $this->assertDatabaseCount('bitacora', 0);
    $this->assertDatabaseCount('contadores', 0);
});

it('responde 401 sin token', function () {
    $response = $this->postJson('/api/v1/parejas/previsualizacion', ['integrantes' => [['edad' => 16], ['edad' => 18]]]);

    $response->assertUnauthorized()->assertJsonPath('codigo', 'no_autenticado');
});

it('responde 403 a los roles que no son capturador', function (Rol $rol) {
    mesasDeUnConcurso2027();

    $response = previsualizarPareja(usuarioConRol($rol), [16, 18]);

    $response->assertForbidden()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('codigo', 'sin_permiso');
})->with(rolesComoDataset(array_values(array_filter(Rol::cases(), fn (Rol $rol) => $rol !== Rol::Capturador))));

it('responde 403 al capturador si su token no trae registro:escribir', function () {
    $capturador = User::factory()->capturador(mesasDeUnConcurso2027()['juvenil'])->create();

    $response = previsualizarPareja($capturador, [16, 18], habilidades: ['registro:leer']);

    $response->assertForbidden()->assertJsonPath('codigo', 'sin_permiso');
});
