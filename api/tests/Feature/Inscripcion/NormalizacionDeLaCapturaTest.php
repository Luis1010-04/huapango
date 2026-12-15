<?php

use App\Models\Integrante;
use App\Models\Pareja;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;

/*
 * Normalización, reglas y avisos de los datos de una pareja (docs/API.md §4) que comparten POST /parejas
 * y POST /parejas/previsualizacion: cada uno se prueba en los dos.
 */

dataset('capturas', [
    'alta' => ['/api/v1/parejas'],
    'previsualización' => ['/api/v1/parejas/previsualizacion'],
]);

/**
 * @param  array<string, mixed>  $cuerpo
 */
function capturar(string $ruta, User $capturador, array $cuerpo): TestResponse
{
    return test()->withToken(tokenDe($capturador))->postJson($ruta, $cuerpo, ['Idempotency-Key' => (string) Str::uuid()]);
}

/**
 * Los dos integrantes del alta válida, con $cambios en el primero.
 *
 * @param  array<string, mixed>  $cambios
 * @return array{integrantes: list<array<string, mixed>>}
 */
function conPrimerIntegrante(array $cambios): array
{
    return ['integrantes' => [
        array_replace(integranteDeAlta('Ana Sofía', 'Hernández', 'Ruiz', 15), $cambios),
        integranteDeAlta('Luis', 'Martínez', null, 16),
    ]];
}

it('rechaza con 422 validacion el mismo dato en el alta y en la previsualización', function (string $ruta, array $cambios, string $campo, string $mensaje) {
    ['capturador' => $capturador] = escenarioDeAlta();

    $response = capturar($ruta, $capturador, altaDePareja($cambios));

    $response->assertUnprocessable()->assertJsonPath('codigo', 'validacion');
    expect($response->json('errores'))->toBe([$campo => [$mensaje]])
        ->and(Pareja::query()->count())->toBe(0);
})->with('capturas')->with([
    'nombre sin letras' => [conPrimerIntegrante(['nombres' => '123']), 'integrantes.0.nombres', 'Escribe al menos una letra en el nombre.'],
    'apellido paterno sin letras' => [conPrimerIntegrante(['apellido_paterno' => '--']), 'integrantes.0.apellido_paterno', 'Escribe al menos una letra en el apellido paterno.'],
    'apellido materno sin letras' => [conPrimerIntegrante(['apellido_materno' => '.']), 'integrantes.0.apellido_materno', 'Escribe al menos una letra en el apellido materno.'],
    'municipio sin letras' => [['municipio' => '42'], 'municipio', 'Escribe al menos una letra en el municipio.'],
    'grupo sin letras' => [['grupo' => '#1'], 'grupo', 'Escribe al menos una letra en el grupo.'],
    'nombre con tabulador' => [conPrimerIntegrante(['nombres' => "Ana\tSofía"]), 'integrantes.0.nombres', 'Hay caracteres invisibles o de control en el nombre (como tabuladores, saltos de línea o espacios de ancho cero); quítalos.'],
    'teléfono con 6 dígitos' => [['telefono' => '123-456'], 'telefono', 'El teléfono debe tener al menos 7 dígitos.'],
    'estilo que no está en el catálogo' => [['estilo' => 'POLKA'], 'estilo', 'El estilo no está en el catálogo del concurso.'],
    'observación de categoría sin categoria_manual' => [['categoria_observacion' => 'Presentaron acta.'], 'categoria_observacion', 'La observación solo va si cambias la categoría: envía también categoria_manual.'],
    'categoria_manual igual a la calculada, sin observación' => [['categoria_manual' => 'juvenil'], 'categoria_observacion', 'Escribe por qué cambias la categoría.'],
]);

it('acepta el mismo dato en el alta y en la previsualización', function (string $ruta, array $cambios) {
    ['capturador' => $capturador] = escenarioDeAlta();

    $response = capturar($ruta, $capturador, altaDePareja($cambios));

    $response->assertSuccessful();
})->with('capturas')->with([
    'estilo en mayúsculas' => [['estilo' => 'HUASTECO']],
    'teléfono con 7 dígitos' => [['telefono' => '123 45-67']],
    'sin teléfono' => [['telefono' => null]],
    'observaciones con saltos de línea de Windows' => [['observaciones' => "Pagó en efectivo.\r\nTrae acta."]],
    'sin apellido materno' => [['integrantes' => [
        ['nombres' => 'Ana', 'apellido_paterno' => 'López', 'edad' => 15],
        ['nombres' => 'Luis', 'apellido_paterno' => 'Martínez', 'apellido_materno' => '', 'edad' => 16],
    ]]],
    'observación de categoría vacía sin categoria_manual' => [['categoria_manual' => null, 'categoria_observacion' => '']],
    '100 caracteres después de quitar los espacios de más' => [conPrimerIntegrante(['nombres' => str_repeat('a', 49).'   '.str_repeat('b', 50)])],
]);

it('guarda y responde los textos del alta ya normalizados', function () {
    ['capturador' => $capturador] = escenarioDeAlta();

    $response = capturar('/api/v1/parejas', $capturador, altaDePareja([
        'estilo' => 'Huasteco',
        'integrantes' => [
            integranteDeAlta('  Ana   Sofía ', "Herna\u{301}ndez", "Ruiz\u{A0} Peña", 15),
            integranteDeAlta('Luis', 'Martínez', '', 16),
        ],
        'municipio' => '  Huejutla   de Reyes',
        'grupo' => "Grupo\u{A0}Xochitl",
        'observaciones' => "Pagó en efectivo.\r\nTrae acta.\rFalta foto.",
        'telefono' => '(000) 123-4567',
    ]));

    $response->assertCreated()
        ->assertJsonPath('data.estilo.clave', 'huasteco')
        ->assertJsonPath('data.integrantes.0.nombres', 'Ana Sofía')
        ->assertJsonPath('data.integrantes.0.apellido_paterno', 'Hernández')
        ->assertJsonPath('data.integrantes.0.apellido_materno', 'Ruiz Peña')
        ->assertJsonPath('data.integrantes.1.apellido_materno', null)
        ->assertJsonPath('data.telefono', '(000) 123-4567');
    expect(Pareja::query()->sole())
        ->municipio->toBe('Huejutla de Reyes')
        ->grupo->toBe('Grupo Xochitl')
        ->observaciones->toBe("Pagó en efectivo.\nTrae acta.\nFalta foto.")
        ->and(Integrante::query()->where('posicion', 1)->sole()->nombreCompleto())->toBe('Ana Sofía Hernández Ruiz Peña');
});

it('toma como la misma petición una Idempotency-Key repetida con el mismo contenido escrito de otra forma', function () {
    ['capturador' => $capturador] = escenarioDeAlta();
    $clave = (string) Str::uuid();
    $primera = registrarPareja($capturador, altaDePareja(['observaciones' => "Línea 1\nLínea 2"]), $clave)->assertCreated();

    $repetida = registrarPareja($capturador, altaDePareja([
        'estilo' => 'HUASTECO',
        'integrantes' => [
            integranteDeAlta(' Ana  Sofía', "Herna\u{301}ndez", 'Ruiz', 15),
            integranteDeAlta('Luis', 'Martínez', '', 16),
        ],
        'municipio' => "Huejutla\u{A0}de  Reyes",
        'grupo' => ' ',
        'observaciones' => "Línea 1\r\nLínea 2",
    ]), $clave);

    $repetida->assertOk()->assertJsonPath('data.folio', $primera->json('data.folio'));
    expect(Pareja::query()->count())->toBe(1);
});

it('avisa integrantes_repetidos si los dos se llaman igual, sin importar acentos, mayúsculas ni espacios', function (string $ruta, array $primero, array $segundo, array $avisos) {
    ['capturador' => $capturador] = escenarioDeAlta();

    $response = capturar($ruta, $capturador, altaDePareja(['integrantes' => [
        integranteDeAlta(...$primero, edad: 15),
        integranteDeAlta(...$segundo, edad: 16),
    ]]));

    $response->assertSuccessful();
    expect($response->json('avisos') ?? $response->json('data.avisos'))->toBe($avisos);
})->with('capturas')->with([
    'mismo nombre con otra escritura' => [
        ['José', 'Pérez', 'López'], ['JOSE', ' perez', 'Lopez'],
        [['codigo' => 'integrantes_repetidos', 'mensaje' => 'Los dos integrantes se llaman igual (José Pérez López); revisa que no sea la misma persona.']],
    ],
    'mismo nombre sin apellido materno' => [
        ['Ana', 'Cruz', null], ['Ana', 'Cruz', null],
        [['codigo' => 'integrantes_repetidos', 'mensaje' => 'Los dos integrantes se llaman igual (Ana Cruz); revisa que no sea la misma persona.']],
    ],
    'solo cambia el apellido materno' => [['Ana', 'Cruz', null], ['Ana', 'Cruz', 'Ruiz'], []],
]);

it('no compara los nombres en la previsualización si a uno le falta el apellido paterno', function () {
    ['capturador' => $capturador] = escenarioDeAlta();

    $response = capturar('/api/v1/parejas/previsualizacion', $capturador, ['integrantes' => [
        ['nombres' => 'Ana', 'edad' => 15],
        ['nombres' => 'Ana', 'apellido_paterno' => 'Cruz', 'edad' => 16],
    ]]);

    $response->assertOk()->assertJsonPath('data.avisos', []);
});

it('previsualiza con la edad de cada integrante y nada más', function () {
    ['capturador' => $capturador] = escenarioDeAlta();

    $response = capturar('/api/v1/parejas/previsualizacion', $capturador, ['integrantes' => [['edad' => 15], ['edad' => 16]]]);

    $response->assertOk()->assertJsonPath('data.categoria_sugerida.clave', 'juvenil');
});
