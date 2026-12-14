<?php

use App\Enums\EventoInscripcion;
use App\Enums\OrigenCategoria;
use App\Enums\Rol;
use App\Models\Bitacora;
use App\Models\Concurso;
use App\Models\Estilo;
use App\Models\Integrante;
use App\Models\Mesa;
use App\Models\Pareja;
use App\Models\Tarjeta;
use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;

/*
 * POST /api/v1/parejas (docs/API.md §4): alta de una pareja en la mesa del capturador, con
 * inscripciones.crear y la habilidad registro:escribir. CA-02 y CA-03 del SRS.
 */

/**
 * Concurso 2027 con el estilo "huasteco", las tarjetas 251 y 252 (mesa Juvenil), 10 (mesa Infantil)
 * y 760 (sin mesa, en la reserva central 751–800 del concurso), y un capturador de la mesa Juvenil.
 *
 * @return array{capturador: User, concurso: Concurso, mesas: array<string, Mesa>}
 */
function escenarioDeAlta(): array
{
    $mesas = mesasDeUnConcurso2027();
    $concurso = Concurso::query()->findOrFail($mesas['juvenil']->concurso_id);
    Estilo::factory()->create(['concurso_id' => $concurso->id, 'clave' => 'huasteco', 'nombre' => 'Huasteco']);

    foreach ([251 => 'juvenil', 252 => 'juvenil', 10 => 'infantil'] as $numero => $mesa) {
        Tarjeta::factory()->create(['concurso_id' => $concurso->id, 'numero' => $numero, 'mesa_id' => $mesas[$mesa]->id]);
    }
    Tarjeta::factory()->create(['concurso_id' => $concurso->id, 'numero' => 760, 'mesa_id' => null]);

    return [
        'capturador' => User::factory()->capturador($mesas['juvenil'])->create(),
        'concurso' => $concurso,
        'mesas' => $mesas,
    ];
}

/**
 * Cuerpo válido del alta: pareja Juvenil (15 y 16 años) con la tarjeta 251. $cambios reemplaza
 * campos de primer nivel.
 *
 * @param  array<string, mixed>  $cambios
 * @return array<string, mixed>
 */
function altaDePareja(array $cambios = []): array
{
    return array_replace([
        'estilo' => 'huasteco',
        'integrantes' => [
            integranteDeAlta('Ana Sofía', 'Hernández', 'Ruiz', 15),
            integranteDeAlta('Luis', 'Martínez', null, 16),
        ],
        'municipio' => 'Huejutla de Reyes',
        'grupo' => null,
        'telefono' => '771 123 4567',
        'observaciones' => null,
        'numero_tarjeta' => 251,
    ], $cambios);
}

/**
 * @return array<string, mixed>
 */
function integranteDeAlta(string $nombres, string $apellidoPaterno, ?string $apellidoMaterno, int $edad): array
{
    return [
        'nombres' => $nombres,
        'apellido_paterno' => $apellidoPaterno,
        'apellido_materno' => $apellidoMaterno,
        'edad' => $edad,
        'documentos' => ['acta' => true, 'curp' => true, 'foto' => true],
        'firma_tutor' => $edad < 18,
    ];
}

/**
 * POST /parejas con el token del usuario (habilidades de su rol, o las dadas) y la Idempotency-Key
 * dada o, si no se indica, una nueva (es obligatoria).
 *
 * @param  array<string, mixed>  $cuerpo
 * @param  list<string>|null  $habilidades
 */
function registrarPareja(User $usuario, array $cuerpo, ?string $idempotencyKey = null, ?array $habilidades = null): TestResponse
{
    app('auth')->forgetGuards();

    return test()->withToken(tokenDe($usuario, $habilidades))->postJson('/api/v1/parejas', $cuerpo, [
        'Idempotency-Key' => $idempotencyKey ?? (string) Str::uuid(),
    ]);
}

it('registra la pareja con folio, tarjeta, sus dos integrantes y la bitácora, y responde 201', function () {
    ['capturador' => $capturador, 'concurso' => $concurso, 'mesas' => $mesas] = escenarioDeAlta();

    $response = registrarPareja($capturador, altaDePareja());

    $folio = "{$concurso->clave}-00001";
    $response->assertCreated()
        ->assertJsonPath('data.folio', $folio)
        ->assertJsonPath('data.estado_inscripcion', 'registrada')
        ->assertJsonPath('data.estilo', ['clave' => 'huasteco', 'nombre' => 'Huasteco'])
        ->assertJsonPath('data.categoria', ['clave' => 'juvenil', 'nombre' => 'Juvenil'])
        ->assertJsonPath('data.categoria_calculada', ['clave' => 'juvenil', 'nombre' => 'Juvenil'])
        ->assertJsonPath('data.categoria_origen', 'sistema')
        ->assertJsonPath('data.promedio_edad', 15.5)
        ->assertJsonPath('data.diferencia_edad', 1)
        ->assertJsonPath('data.numero_tarjeta', 251)
        ->assertJsonPath('data.mesa', 'Mesa Juvenil')
        ->assertJsonPath('data.integrantes.0.nombres', 'Ana Sofía')
        ->assertJsonPath('data.integrantes.0.documentos', ['acta' => true, 'curp' => true, 'ine' => false, 'foto' => true, 'hoja_preregistro' => false])
        ->assertJsonPath('data.integrantes.1.apellido_materno', null)
        ->assertJsonPath('avisos', []);

    $pareja = Pareja::query()->sole();
    expect($pareja->folio)->toBe($folio)
        ->and($pareja->mesa_id)->toBe($mesas['juvenil']->id)
        ->and($pareja->registrada_por)->toBe($capturador->id)
        ->and($pareja->tarjeta?->numero)->toBe(251)
        ->and(Integrante::query()->where('pareja_id', $pareja->id)->orderBy('posicion')->pluck('posicion')->all())->toBe([1, 2]);
    $registro = Bitacora::query()->sole();
    expect($registro->accion)->toBe(EventoInscripcion::ParejaRegistrada->value)
        ->and($registro->entidad_id)->toBe($pareja->id)
        ->and($registro->user_id)->toBe($capturador->id)
        ->and($registro->concurso_id)->toBe($concurso->id)
        ->and($registro->despues)->toEqual([
            'folio' => $folio, 'numero_tarjeta' => 251, 'estilo' => 'huasteco', 'categoria' => 'juvenil',
            'categoria_calculada' => 'juvenil', 'categoria_origen' => 'sistema', 'estado_inscripcion' => 'registrada',
            'origen' => 'api',
        ]);
});

it('consulta la mesa, el concurso y las categorías una sola vez por alta', function () {
    ['capturador' => $capturador] = escenarioDeAlta();
    $consultas = [];
    DB::listen(function (QueryExecuted $consulta) use (&$consultas): void {
        // Cuenta la búsqueda del contexto; las relaciones que se cargan para la respuesta
        // ("tabla"."id" in (...)) no son parte de ella.
        if (preg_match('/^select .* from "(mesas|concursos|categorias)" /', $consulta->sql, $tabla) === 1
            && ! str_contains($consulta->sql, '"."id" in (')) {
            $consultas[] = $tabla[1];
        }
    });

    $response = registrarPareja($capturador, altaDePareja());

    $response->assertCreated();
    expect(array_count_values($consultas))->toEqual(['mesas' => 1, 'concursos' => 1, 'categorias' => 1]);
});

it('registra en Adulto con avisos la pareja de 16 y 18 capturada en la mesa Juvenil (CA-02)', function () {
    ['capturador' => $capturador] = escenarioDeAlta();

    $response = registrarPareja($capturador, altaDePareja(['integrantes' => [
        integranteDeAlta('Ana Sofía', 'Hernández', 'Ruiz', 16),
        integranteDeAlta('Luis', 'Martínez', null, 18),
    ]]));

    $response->assertCreated()
        ->assertJsonPath('data.categoria.clave', 'adulto')
        ->assertJsonPath('data.integrantes.0.categoria.clave', 'juvenil')
        ->assertJsonPath('avisos.*.codigo', ['categoria_del_mayor', 'categoria_distinta_a_mesa']);
});

it('rechaza con 422 el cambio de categoría sin observación (CA-03)', function () {
    ['capturador' => $capturador] = escenarioDeAlta();

    $response = registrarPareja($capturador, altaDePareja(['categoria_manual' => 'adulto']));

    $response->assertUnprocessable()->assertJsonPath('codigo', 'validacion');
    expect($response->json('errores')['categoria_observacion'] ?? null)->toBe(['Escribe por qué cambias la categoría.'])
        ->and(Pareja::query()->count())->toBe(0);
});

it('guarda la categoría elegida por el capturador con su observación y conserva la calculada (CA-03)', function () {
    ['capturador' => $capturador] = escenarioDeAlta();

    $response = registrarPareja($capturador, altaDePareja([
        'categoria_manual' => 'adulto',
        'categoria_observacion' => 'Presentaron acta: el integrante cumple 18 antes del corte.',
    ]));

    $response->assertCreated()
        ->assertJsonPath('data.categoria.clave', 'adulto')
        ->assertJsonPath('data.categoria_calculada.clave', 'juvenil')
        ->assertJsonPath('data.categoria_origen', 'capturador')
        ->assertJsonPath('data.categoria_observacion', 'Presentaron acta: el integrante cumple 18 antes del corte.');
    expect(Bitacora::query()->sole())
        ->motivo->toBe('Presentaron acta: el integrante cumple 18 antes del corte.')
        ->despues->toMatchArray(['categoria' => 'adulto', 'categoria_calculada' => 'juvenil', 'categoria_origen' => 'capturador']);
});

it('rechaza con 422 categoria_menor_a_la_calculada bajar la categoría y no registra nada (RF-INS-08)', function (array $edades, string $categoriaManual, string $mensaje) {
    ['capturador' => $capturador] = escenarioDeAlta();

    $response = registrarPareja($capturador, altaDePareja([
        'integrantes' => [
            integranteDeAlta('Ana Sofía', 'Hernández', 'Ruiz', $edades[0]),
            integranteDeAlta('Luis', 'Martínez', null, $edades[1]),
        ],
        'categoria_manual' => $categoriaManual,
        'categoria_observacion' => 'El grupo pidió competir en la categoría menor.',
    ]));

    $response->assertUnprocessable()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertExactJson([
            'type' => 'about:blank',
            'title' => 'Categoría menor a la calculada',
            'status' => 422,
            'detail' => 'El capturador solo puede subir la categoría; bajarla lo decide el encargado del evento. No se registró la pareja.',
            'codigo' => 'categoria_menor_a_la_calculada',
            'errores' => ['categoria_manual' => [$mensaje]],
        ]);
    expect(Pareja::query()->count())->toBe(0)
        ->and(Bitacora::query()->count())->toBe(0);
})->with([
    'un nivel: de Juvenil a Infantil' => [[15, 16], 'infantil', 'No puedes bajar la categoría de Juvenil a Infantil: solo se puede subir. Bajarla lo decide el encargado del evento.'],
    'dos niveles: de Adulto a Infantil' => [[18, 20], 'infantil', 'No puedes bajar la categoría de Adulto a Infantil: solo se puede subir. Bajarla lo decide el encargado del evento.'],
]);

it('registra la categoría manual si sube la calculada o es la misma (RF-INS-08)', function (array $edades, string $categoriaManual) {
    ['capturador' => $capturador] = escenarioDeAlta();

    $response = registrarPareja($capturador, altaDePareja([
        'integrantes' => [
            integranteDeAlta('Ana Sofía', 'Hernández', 'Ruiz', $edades[0]),
            integranteDeAlta('Luis', 'Martínez', null, $edades[1]),
        ],
        'categoria_manual' => $categoriaManual,
        'categoria_observacion' => 'Presentaron acta: compiten en la categoría elegida.',
    ]));

    $response->assertCreated()->assertJsonPath('data.categoria.clave', $categoriaManual);
    expect(Pareja::query()->sole()->categoria?->clave)->toBe($categoriaManual);
})->with([
    'sube: de Infantil a Juvenil' => [[10, 11], 'juvenil'],
    'la misma: Juvenil' => [[15, 16], 'juvenil'],
]);

it('no cuenta como cambio elegir la categoría calculada: origen sistema y sin observación (RF-INS-08)', function () {
    ['capturador' => $capturador] = escenarioDeAlta();

    $response = registrarPareja($capturador, altaDePareja([
        'categoria_manual' => 'juvenil',
        'categoria_observacion' => 'Confirmé la categoría con el grupo.',
    ]));

    $response->assertCreated()
        ->assertJsonPath('data.categoria.clave', 'juvenil')
        ->assertJsonPath('data.categoria_origen', 'sistema')
        ->assertJsonPath('data.categoria_observacion', null);
    expect(Pareja::query()->sole())
        ->categoria_origen->toBe(OrigenCategoria::Sistema)
        ->categoria_observacion->toBeNull();
    expect(Bitacora::query()->sole())
        ->motivo->toBeNull()
        ->despues->toMatchArray(['categoria' => 'juvenil', 'categoria_calculada' => 'juvenil', 'categoria_origen' => 'sistema']);
});

it('devuelve la misma pareja con 200, y no 409, al repetir la Idempotency-Key con la categoría calculada como manual', function () {
    ['capturador' => $capturador] = escenarioDeAlta();
    $clave = '3f1c2a7e-8b4d-4c1e-9f2a-6d5b7c8e9a01';
    $alta = altaDePareja(['categoria_manual' => 'juvenil', 'categoria_observacion' => 'Confirmé la categoría con el grupo.']);
    $primera = registrarPareja($capturador, $alta, $clave)->assertCreated();

    $repetida = registrarPareja($capturador, $alta, $clave);

    $repetida->assertOk()->assertJsonPath('data.folio', $primera->json('data.folio'));
    expect(Pareja::query()->count())->toBe(1);
});

it('avisa categoria_distinta_a_mesa comparando la mesa con la categoría registrada, no con la calculada (RF-INS-07)', function (array $edades, array $cambios, array $mensajes) {
    ['capturador' => $capturador] = escenarioDeAlta();

    $response = registrarPareja($capturador, altaDePareja([
        'integrantes' => [
            integranteDeAlta('Ana Sofía', 'Hernández', 'Ruiz', $edades[0]),
            integranteDeAlta('Luis', 'Martínez', null, $edades[1]),
        ],
        ...$cambios,
    ]));

    $response->assertCreated();
    $avisosDeMesa = collect($response->json('avisos'))->where('codigo', 'categoria_distinta_a_mesa')->pluck('mensaje')->values()->all();
    expect($avisosDeMesa)->toBe($mensajes);
})->with([
    'sin cambio: calculada Adulto en la mesa Juvenil' => [[16, 18], [], ['Esta pareja corresponde a Adulto, llévala a la mesa Adulto.']],
    'sin cambio: calculada Juvenil en la mesa Juvenil' => [[15, 16], [], []],
    'cambio de Juvenil a Adulto en la mesa Juvenil' => [[15, 16], ['categoria_manual' => 'adulto', 'categoria_observacion' => 'Presentaron acta.'], ['Esta pareja corresponde a Adulto, llévala a la mesa Adulto.']],
    'cambio de Infantil a Juvenil en la mesa Juvenil' => [[10, 11], ['categoria_manual' => 'juvenil', 'categoria_observacion' => 'Presentaron acta.'], []],
]);

it('rechaza con 422 edad_fuera_de_rango a un integrante menor de 6 y no guarda nada', function () {
    ['capturador' => $capturador] = escenarioDeAlta();

    $response = registrarPareja($capturador, altaDePareja(['integrantes' => [
        integranteDeAlta('Ana', 'Hernández', null, 5),
        integranteDeAlta('Luis', 'Martínez', null, 8),
    ]]));

    $response->assertUnprocessable()->assertJsonPath('codigo', 'edad_fuera_de_rango');
    expect(Pareja::query()->count())->toBe(0)
        ->and(Bitacora::query()->count())->toBe(0);
});

it('rechaza con 422 tarjeta_inexistente un número que no existe en el concurso', function () {
    ['capturador' => $capturador] = escenarioDeAlta();

    $response = registrarPareja($capturador, altaDePareja(['numero_tarjeta' => 999]));

    $response->assertUnprocessable()
        ->assertJsonPath('codigo', 'tarjeta_inexistente')
        ->assertJsonPath('errores', ['numero_tarjeta' => ['La tarjeta 999 no existe en el concurso.']]);
    expect(Pareja::query()->count())->toBe(0);
});

it('rechaza con 422 tarjeta_ocupada un número que ya tiene una pareja activa', function () {
    ['capturador' => $capturador] = escenarioDeAlta();
    registrarPareja($capturador, altaDePareja())->assertCreated();

    $response = registrarPareja($capturador, altaDePareja(['integrantes' => [
        integranteDeAlta('Marta', 'López', null, 14),
        integranteDeAlta('Pedro', 'Gómez', null, 15),
    ]]));

    $response->assertUnprocessable()
        ->assertJsonPath('codigo', 'tarjeta_ocupada')
        ->assertJsonPath('errores', ['numero_tarjeta' => ['La tarjeta 251 ya está asignada a otra pareja; toma otra.']]);
    expect(Pareja::query()->count())->toBe(1);
});

/**
 * Simula otra alta que se confirma justo antes del INSERT de esta: una copia de la pareja que se va
 * a crear, con $cambios, se guarda primero. Entre procesos, el FOR UPDATE de la tarjeta no lo deja
 * pasar; aquí sirve para llegar a la defensa de la base (el índice único).
 *
 * @param  array<string, mixed>  $cambios
 */
function otraAltaSeAdelanta(array $cambios = []): void
{
    Pareja::creating(function (Pareja $alta) use ($cambios): void {
        $alta->replicate()->forceFill(['idempotency_key' => null, ...$cambios])->saveQuietly();
    });
}

it('responde 422 tarjeta_ocupada si otra alta toma la tarjeta justo antes del INSERT', function () {
    ['capturador' => $capturador] = escenarioDeAlta();
    otraAltaSeAdelanta(['folio' => 'OTRA-00001']);

    $response = registrarPareja($capturador, altaDePareja());

    $response->assertUnprocessable()
        ->assertJsonPath('codigo', 'tarjeta_ocupada')
        ->assertJsonPath('errores', ['numero_tarjeta' => ['La tarjeta 251 ya está asignada a otra pareja; toma otra.']]);
    expect(Pareja::query()->count())->toBe(0)
        ->and(Bitacora::query()->count())->toBe(0);
});

it('no confunde otra violación de unicidad con la tarjeta ocupada aunque los datos nombren su índice', function () {
    ['capturador' => $capturador, 'concurso' => $concurso] = escenarioDeAlta();
    $otraTarjeta = Tarjeta::query()->where('concurso_id', $concurso->id)->where('numero', 252)->sole();
    otraAltaSeAdelanta(['tarjeta_id' => $otraTarjeta->id]);

    $response = registrarPareja($capturador, altaDePareja(['observaciones' => 'parejas_tarjeta_activa_unique']));

    $response->assertInternalServerError()->assertJsonPath('codigo', 'error_interno');
    expect(Pareja::query()->count())->toBe(0);
});

it('acepta la tarjeta de una pareja dada de baja', function () {
    ['capturador' => $capturador] = escenarioDeAlta();
    registrarPareja($capturador, altaDePareja())->assertCreated();
    DB::table('parejas')->update([
        'estado' => 'inactiva', 'inactivada_at' => now(), 'inactivada_por' => $capturador->id, 'motivo_inactivacion' => 'Prueba',
    ]);

    $response = registrarPareja($capturador, altaDePareja(['integrantes' => [
        integranteDeAlta('Marta', 'López', null, 14),
        integranteDeAlta('Pedro', 'Gómez', null, 15),
    ]]));

    $response->assertCreated()->assertJsonPath('data.numero_tarjeta', 251);
});

it('registra con el aviso tarjeta_fuera_de_rango una tarjeta del rango de otra mesa', function () {
    ['capturador' => $capturador] = escenarioDeAlta();

    $response = registrarPareja($capturador, altaDePareja(['numero_tarjeta' => 10]));

    $response->assertCreated()
        ->assertJsonPath('data.numero_tarjeta', 10)
        ->assertJsonPath('avisos', [[
            'codigo' => 'tarjeta_fuera_de_rango',
            'mensaje' => 'La tarjeta 10 no es del rango de Mesa Juvenil (251 a 500); confirma el número.',
        ]]);
    expect(Pareja::query()->sole()->tarjeta?->numero)->toBe(10);
});

it('registra en la mesa del capturador autenticado e ignora un mesa_id enviado en el cuerpo', function () {
    ['capturador' => $capturador, 'mesas' => $mesas] = escenarioDeAlta();

    $response = registrarPareja($capturador, altaDePareja(['mesa_id' => $mesas['infantil']->id, 'numero_tarjeta' => 10]));

    $response->assertCreated()
        ->assertJsonPath('data.mesa', 'Mesa Juvenil')
        ->assertJsonPath('avisos.*.codigo', ['tarjeta_fuera_de_rango']);
    expect(Pareja::query()->sole()->mesa_id)->toBe($mesas['juvenil']->id);
});

it('repite el aviso tarjeta_fuera_de_rango al repetir el alta con la misma Idempotency-Key', function () {
    ['capturador' => $capturador] = escenarioDeAlta();
    $clave = '3f1c2a7e-8b4d-4c1e-9f2a-6d5b7c8e9a01';
    registrarPareja($capturador, altaDePareja(['numero_tarjeta' => 10]), $clave)->assertCreated();

    $repetida = registrarPareja($capturador, altaDePareja(['numero_tarjeta' => 10]), $clave);

    $repetida->assertOk()->assertJsonPath('avisos.*.codigo', ['tarjeta_fuera_de_rango']);
});

it('rechaza con 422 tarjeta_de_reserva un número de la reserva central y no guarda nada', function () {
    ['capturador' => $capturador] = escenarioDeAlta();

    $response = registrarPareja($capturador, altaDePareja(['numero_tarjeta' => 760]));

    $response->assertUnprocessable()
        ->assertJsonPath('codigo', 'tarjeta_de_reserva')
        ->assertJsonPath('errores', ['numero_tarjeta' => ['La tarjeta 760 es de la reserva central; toma otra.']]);
    expect(Pareja::query()->count())->toBe(0)
        ->and(Bitacora::query()->count())->toBe(0);
});

/**
 * Adulto pasa a 501–700 y la reserva del concurso a 701–800 (los triggers lo permiten en ese orden).
 * Las tarjetas que ya existían conservan el mesa_id de Adulto: el seeder no las corrige.
 *
 * @param  array{capturador: User, concurso: Concurso, mesas: array<string, Mesa>}  $escenario
 */
function reservaTomaElFinalDeAdulto(array $escenario): void
{
    $escenario['mesas']['adulto']->update(['tarjeta_hasta' => 700]);
    $escenario['concurso']->update(['reserva_desde' => 701, 'reserva_hasta' => 800]);
}

it('rechaza con 422 tarjeta_de_reserva un número que pasó a la reserva aunque su tarjeta siga en Adulto', function (int $numero) {
    $escenario = escenarioDeAlta();
    reservaTomaElFinalDeAdulto($escenario);
    Tarjeta::factory()->deMesa($escenario['mesas']['adulto'])->create(['numero' => $numero]);
    $capturadorDeAdulto = User::factory()->capturador($escenario['mesas']['adulto'])->create();

    $response = registrarPareja($capturadorDeAdulto, altaDePareja(['numero_tarjeta' => $numero]));

    $response->assertUnprocessable()
        ->assertJsonPath('codigo', 'tarjeta_de_reserva')
        ->assertJsonPath('errores', ['numero_tarjeta' => ["La tarjeta {$numero} es de la reserva central; toma otra."]]);
    expect(Pareja::query()->count())->toBe(0);
})->with([
    'primero de la nueva reserva' => [701],
    'último que era de Adulto' => [750],
]);

it('acepta el último número que sigue en el rango de Adulto, junto a la nueva reserva', function () {
    $escenario = escenarioDeAlta();
    reservaTomaElFinalDeAdulto($escenario);
    Tarjeta::factory()->deMesa($escenario['mesas']['adulto'])->create(['numero' => 700]);
    $capturadorDeAdulto = User::factory()->capturador($escenario['mesas']['adulto'])->create();

    $response = registrarPareja($capturadorDeAdulto, altaDePareja(['numero_tarjeta' => 700]));

    $response->assertCreated()->assertJsonPath('data.numero_tarjeta', 700);
});

it('acepta una tarjeta sin mesa que ya no es de la reserva', function () {
    ['capturador' => $capturador, 'concurso' => $concurso] = escenarioDeAlta();
    $concurso->update(['reserva_desde' => 761, 'reserva_hasta' => 800]);

    $response = registrarPareja($capturador, altaDePareja(['numero_tarjeta' => 760]));

    $response->assertCreated()->assertJsonPath('data.numero_tarjeta', 760);
});

it('avisa si un integrante se llama igual que otro inscrito, sin importar acentos ni mayúsculas', function () {
    ['capturador' => $capturador] = escenarioDeAlta();
    registrarPareja($capturador, altaDePareja(['integrantes' => [
        integranteDeAlta('José', 'Pérez', 'López', 15),
        integranteDeAlta('Luis', 'Martínez', null, 16),
    ]]))->assertCreated();

    $response = registrarPareja($capturador, altaDePareja([
        'numero_tarjeta' => 252,
        'integrantes' => [
            integranteDeAlta('JOSE', 'PEREZ', 'LOPEZ', 15),
            integranteDeAlta('Pedro', 'Gómez', null, 16),
        ],
    ]));

    $response->assertCreated()->assertJsonPath('avisos', [[
        'codigo' => 'nombre_duplicado',
        'mensaje' => 'JOSE PEREZ LOPEZ ya está inscrito en otra pareja; revisa que no sea la misma persona.',
    ]]);
});

it('devuelve la misma pareja con 200 si se repite la Idempotency-Key con los mismos datos', function () {
    ['capturador' => $capturador] = escenarioDeAlta();
    $clave = '3f1c2a7e-8b4d-4c1e-9f2a-6d5b7c8e9a01';
    $primera = registrarPareja($capturador, altaDePareja(), $clave)->assertCreated();

    $repetida = registrarPareja($capturador, altaDePareja(), $clave);

    $repetida->assertOk()->assertJsonPath('data.folio', $primera->json('data.folio'));
    expect(Pareja::query()->count())->toBe(1)
        ->and(Bitacora::query()->count())->toBe(1);
});

it('responde 409 idempotencia_en_conflicto si se repite la Idempotency-Key con otros datos', function () {
    ['capturador' => $capturador] = escenarioDeAlta();
    $clave = '3f1c2a7e-8b4d-4c1e-9f2a-6d5b7c8e9a01';
    registrarPareja($capturador, altaDePareja(), $clave)->assertCreated();

    $response = registrarPareja($capturador, altaDePareja(['municipio' => 'Tlanchinol']), $clave);

    $response->assertConflict()->assertJsonPath('codigo', 'idempotencia_en_conflicto');
    expect(Pareja::query()->count())->toBe(1);
});

it('no comparte la Idempotency-Key entre capturadores', function () {
    ['capturador' => $capturador, 'mesas' => $mesas] = escenarioDeAlta();
    $otroCapturador = User::factory()->capturador($mesas['juvenil'])->create();
    $clave = '3f1c2a7e-8b4d-4c1e-9f2a-6d5b7c8e9a01';
    registrarPareja($capturador, altaDePareja(), $clave)->assertCreated();

    $response = registrarPareja($otroCapturador, altaDePareja(['numero_tarjeta' => 252]), $clave);

    $response->assertCreated();
    expect(Pareja::query()->count())->toBe(2);
});

it('responde 422 validacion con el mensaje del campo si los datos no tienen el formato', function (array $cambios, string $campo, string $mensaje, ?string $idempotencyKey) {
    ['capturador' => $capturador] = escenarioDeAlta();

    $response = registrarPareja($capturador, altaDePareja($cambios), $idempotencyKey);

    $response->assertUnprocessable()->assertJsonPath('codigo', 'validacion');
    // La clave del campo puede llevar puntos ("integrantes.0.nombres"): se lee tal cual.
    expect($response->json('errores')[$campo][0] ?? null)->toBe($mensaje)
        ->and(Pareja::query()->count())->toBe(0);
})->with([
    'Idempotency-Key que no es UUID' => [[], 'idempotency_key', 'La cabecera Idempotency-Key debe ser un UUID.', 'reintento-1'],
    'estilo que no está en el catálogo' => [['estilo' => 'polka'], 'estilo', 'El estilo no está en el catálogo del concurso.', null],
    'sin municipio' => [['municipio' => '  '], 'municipio', 'Escribe el municipio.', null],
    'teléfono con letras' => [['telefono' => '771-ABC'], 'telefono', 'El teléfono solo puede tener números, espacios, +, guiones y paréntesis.', null],
    'tarjeta como texto' => [['numero_tarjeta' => '251'], 'numero_tarjeta', 'El número de tarjeta debe ser un número entero.', null],
    'tarjeta mayor que el entero de la base' => [['numero_tarjeta' => 2147483648], 'numero_tarjeta', 'El número de tarjeta no existe en el concurso.', null],
    'categoría que no existe' => [['categoria_manual' => 'veteranos', 'categoria_observacion' => 'x'], 'categoria_manual', 'La categoría no está en el catálogo del concurso.', null],
    'un solo integrante' => [['integrantes' => [integranteDeAlta('Ana', 'Hernández', null, 15)]], 'integrantes', 'La pareja debe tener exactamente 2 integrantes.', null],
    'integrante sin nombre' => [['integrantes' => [array_replace(integranteDeAlta('Ana', 'Hernández', null, 15), ['nombres' => '']), integranteDeAlta('Luis', 'Martínez', null, 16)]], 'integrantes.0.nombres', 'Escribe el nombre del integrante.', null],
    'documento marcado con texto' => [['integrantes' => [array_replace(integranteDeAlta('Ana', 'Hernández', null, 15), ['documentos' => ['acta' => 'sí']]), integranteDeAlta('Luis', 'Martínez', null, 16)]], 'integrantes.0.documentos.acta', 'Cada documento se marca con true o false.', null],
    'firma de tutor con 1' => [['integrantes' => [array_replace(integranteDeAlta('Ana', 'Hernández', null, 15), ['firma_tutor' => 1]), integranteDeAlta('Luis', 'Martínez', null, 16)]], 'integrantes.0.firma_tutor', 'La firma de tutor se marca con true o false.', null],
]);

it('responde 422 validacion, y no 500, si un texto trae el separador U+001C', function (array $cambios, string $campo, string $mensaje) {
    ['capturador' => $capturador] = escenarioDeAlta();

    $response = registrarPareja($capturador, altaDePareja($cambios));

    $response->assertUnprocessable()->assertJsonPath('codigo', 'validacion');
    expect($response->json('errores')[$campo][0] ?? null)->toBe($mensaje)
        ->and(Pareja::query()->count())->toBe(0);
})->with([
    'nombres' => [['integrantes' => [array_replace(integranteDeAlta('Ana', 'Hernández', null, 15), ['nombres' => "\u{1C}"]), integranteDeAlta('Luis', 'Martínez', null, 16)]], 'integrantes.0.nombres', 'Hay caracteres invisibles o de control en el nombre (como tabuladores, saltos de línea o espacios de ancho cero); quítalos.'],
    'apellido paterno' => [['integrantes' => [array_replace(integranteDeAlta('Ana', 'Hernández', null, 15), ['apellido_paterno' => "\u{1C}"]), integranteDeAlta('Luis', 'Martínez', null, 16)]], 'integrantes.0.apellido_paterno', 'Hay caracteres invisibles o de control en el apellido paterno (como tabuladores, saltos de línea o espacios de ancho cero); quítalos.'],
    'apellido materno' => [['integrantes' => [integranteDeAlta('Ana', 'Hernández', 'Ruiz', 15), integranteDeAlta('Luis', 'Martínez', "\u{1C}", 16)]], 'integrantes.1.apellido_materno', 'Hay caracteres invisibles o de control en el apellido materno (como tabuladores, saltos de línea o espacios de ancho cero); quítalos.'],
    'municipio' => [['municipio' => "\u{1C}"], 'municipio', 'Hay caracteres invisibles o de control en el municipio (como tabuladores, saltos de línea o espacios de ancho cero); quítalos.'],
    'grupo' => [['grupo' => "\u{1C}"], 'grupo', 'Hay caracteres invisibles o de control en el grupo (como tabuladores, saltos de línea o espacios de ancho cero); quítalos.'],
    'teléfono' => [['telefono' => "771\u{1C}1234567"], 'telefono', 'Hay caracteres invisibles o de control en el teléfono (como tabuladores, saltos de línea o espacios de ancho cero); quítalos.'],
    'observaciones' => [['observaciones' => "\u{1C}"], 'observaciones', 'Hay caracteres invisibles o de control en las observaciones; solo se permiten saltos de línea y tabuladores.'],
    'observación del cambio de categoría' => [['categoria_manual' => 'adulto', 'categoria_observacion' => "\u{1C}"], 'categoria_observacion', 'Hay caracteres invisibles o de control en la observación (como tabuladores, saltos de línea o espacios de ancho cero); quítalos.'],
]);

it('rechaza con 422 validacion un nombre con un carácter de control o invisible, que antes evitaba el aviso nombre_duplicado', function (string $nombres) {
    ['capturador' => $capturador] = escenarioDeAlta();

    $response = registrarPareja($capturador, altaDePareja(['integrantes' => [
        integranteDeAlta($nombres, 'Pérez', 'López', 15),
        integranteDeAlta('Luis', 'Martínez', null, 16),
    ]]));

    $response->assertUnprocessable()->assertJsonPath('codigo', 'validacion');
    expect($response->json('errores')['integrantes.0.nombres'] ?? null)->toBe(['Hay caracteres invisibles o de control en el nombre (como tabuladores, saltos de línea o espacios de ancho cero); quítalos.'])
        ->and(Pareja::query()->count())->toBe(0);
})->with([
    'byte nulo' => ["Jo\0sé"],
    'espacio de ancho cero U+200B' => ["Jo\u{200B}sé"],
    'unión de ancho cero U+200D' => ["Jo\u{200D}sé"],
    'guion suave U+00AD' => ["Jo\u{AD}sé"],
    'cambio de dirección U+202E' => ["Jo\u{202E}sé"],
]);

it('responde 422 validacion, y no 409, al repetir con la misma Idempotency-Key un alta con un byte nulo', function () {
    ['capturador' => $capturador] = escenarioDeAlta();
    $clave = '3f1c2a7e-8b4d-4c1e-9f2a-6d5b7c8e9a01';
    $alta = altaDePareja(['observaciones' => "Pagó\0 en efectivo."]);
    registrarPareja($capturador, $alta, $clave)->assertUnprocessable();

    $repetida = registrarPareja($capturador, $alta, $clave);

    $repetida->assertUnprocessable()->assertJsonPath('codigo', 'validacion');
    expect($repetida->json('errores')['observaciones'] ?? null)->toBe(['Hay caracteres invisibles o de control en las observaciones; solo se permiten saltos de línea y tabuladores.'])
        ->and(Pareja::query()->count())->toBe(0);
});

it('guarda las observaciones con sus saltos de línea y tabuladores', function () {
    ['capturador' => $capturador] = escenarioDeAlta();
    $observaciones = "Pagó en efectivo.\nFalta la hoja de preregistro:\tla trae mañana.";

    $response = registrarPareja($capturador, altaDePareja(['observaciones' => $observaciones]));

    $response->assertCreated()->assertJsonPath('data.observaciones', $observaciones);
    expect(Pareja::query()->sole()->observaciones)->toBe($observaciones);
});

it('rechaza con 422 validacion los integrantes enviados como objeto con claves "0" y "1" y no registra nada', function () {
    ['capturador' => $capturador] = escenarioDeAlta();

    $response = registrarPareja($capturador, altaDePareja(['integrantes' => (object) [
        integranteDeAlta('Ana Sofía', 'Hernández', 'Ruiz', 15),
        integranteDeAlta('Luis', 'Martínez', null, 16),
    ]]));

    $response->assertUnprocessable()->assertJsonPath('codigo', 'validacion');
    expect($response->json('errores')['integrantes'] ?? null)->toBe(['Los integrantes deben ser una lista.'])
        ->and(Pareja::query()->count())->toBe(0);
});

it('responde 422 validacion y no registra nada si falta la Idempotency-Key o viene vacía', function (array $encabezados) {
    ['capturador' => $capturador] = escenarioDeAlta();

    $response = $this->withToken(tokenDe($capturador))->postJson('/api/v1/parejas', altaDePareja(), $encabezados);

    $response->assertUnprocessable()->assertJsonPath('codigo', 'validacion');
    expect($response->json('errores')['idempotency_key'] ?? null)->toBe(['Falta la cabecera Idempotency-Key: envía un UUID nuevo por cada alta.'])
        ->and(Pareja::query()->count())->toBe(0);
})->with([
    'sin la cabecera' => [[]],
    'con la cabecera vacía' => [['Idempotency-Key' => '']],
]);

it('responde 401 sin token', function () {
    $response = $this->postJson('/api/v1/parejas', altaDePareja());

    $response->assertUnauthorized()->assertJsonPath('codigo', 'no_autenticado');
});

it('responde 403 a los roles que no son capturador', function (Rol $rol) {
    escenarioDeAlta();

    $response = registrarPareja(usuarioConRol($rol), altaDePareja());

    $response->assertForbidden()->assertJsonPath('codigo', 'sin_permiso');
    expect(Pareja::query()->count())->toBe(0);
})->with(rolesComoDataset(array_values(array_filter(Rol::cases(), fn (Rol $rol) => $rol !== Rol::Capturador))));

it('responde 403 al capturador si su token no trae registro:escribir', function () {
    ['capturador' => $capturador] = escenarioDeAlta();

    $response = registrarPareja($capturador, altaDePareja(), habilidades: ['registro:leer']);

    $response->assertForbidden()->assertJsonPath('codigo', 'sin_permiso');
});
