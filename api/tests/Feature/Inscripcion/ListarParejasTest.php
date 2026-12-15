<?php

use App\Enums\EstadoInscripcion;
use App\Enums\OrigenCategoria;
use App\Enums\Rol;
use App\Models\Estilo;
use App\Models\Mesa;
use App\Models\Pareja;
use App\Models\Tarjeta;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;

/*
 * GET /api/v1/parejas (docs/API.md §4.4): tabla paginada en el servidor, con búsqueda, filtros y orden. El
 * alcance y el perfil de cada rol son los del detalle (§4.2).
 */

/**
 * @param  array<string, mixed>  $parametros
 * @param  list<string>|null  $habilidades
 */
function listarParejas(User $usuario, array $parametros = [], ?array $habilidades = null): TestResponse
{
    app('auth')->forgetGuards();

    return test()->withToken(tokenDe($usuario, $habilidades))->getJson('/api/v1/parejas?'.http_build_query($parametros));
}

/**
 * Los folios de la página, en orden.
 *
 * @return list<string>
 */
function foliosDe(TestResponse $response): array
{
    return $response->assertOk()->json('data.*.folio');
}

/**
 * Pareja de la mesa con los nombres de su primer integrante; el segundo es Rogelio Zamudio.
 *
 * @param  array<string, mixed>  $atributos
 */
function parejaConNombre(Mesa $mesa, string $folio, string $nombres, string $paterno, ?string $materno = null, array $atributos = []): Pareja
{
    $pareja = parejaDeMesa($mesa, ['folio' => $folio, ...$atributos]);
    $pareja->integrantes()->where('posicion', 1)->update(['nombres' => $nombres, 'apellido_paterno' => $paterno, 'apellido_materno' => $materno]);
    $pareja->integrantes()->where('posicion', 2)->update(['nombres' => 'Rogelio', 'apellido_paterno' => 'Zamudio']);

    return $pareja;
}

// --- Alcance y perfil por rol ---------------------------------------------------------------------------

it('lista a cada rol las parejas que le tocan', function (Rol $rol, array $esperados) {
    $mesas = mesasDeUnConcurso2027();
    parejaDeMesa($mesas['juvenil'], ['folio' => 'JUV-ACTIVA']);
    parejaDeMesa($mesas['juvenil'], ['folio' => 'JUV-BAJA'], Pareja::factory()->inactiva());
    parejaDeMesa($mesas['infantil'], ['folio' => 'INF-ACTIVA']);
    parejaDeMesa($mesas['infantil'], ['folio' => 'INF-BAJA'], Pareja::factory()->inactiva());
    $usuario = $rol === Rol::Capturador ? User::factory()->capturador($mesas['juvenil'])->create() : usuarioConRol($rol);

    $response = listarParejas($usuario, ['orden' => 'folio']);

    expect(foliosDe($response))->toBe($esperados);
    $response->assertJsonPath('meta.total', count($esperados))->assertJsonPath('meta.total_filtrado', count($esperados));
})->with([
    'capturador: las activas de su mesa' => [Rol::Capturador, ['JUV-ACTIVA']],
    'encargado_evento: todas' => [Rol::EncargadoEvento, ['INF-ACTIVA', 'INF-BAJA', 'JUV-ACTIVA', 'JUV-BAJA']],
    'auditor: todas' => [Rol::Auditor, ['INF-ACTIVA', 'INF-BAJA', 'JUV-ACTIVA', 'JUV-BAJA']],
    'organizador: las activas' => [Rol::Organizador, ['INF-ACTIVA', 'JUV-ACTIVA']],
    'cobrador: las activas' => [Rol::Cobrador, ['INF-ACTIVA', 'JUV-ACTIVA']],
]);

it('responde 403 sin_permiso a ADT, JUR y MC en el listado', function (Rol $rol) {
    parejaDeMesa(mesasDeUnConcurso2027()['juvenil']);

    listarParejas(usuarioConRol($rol))->assertForbidden()->assertJsonPath('codigo', 'sin_permiso')->assertJsonMissingPath('data');
})->with(rolesComoDataset(ROLES_SIN_CONSULTA_DE_PAREJAS));

it('responde 403 sin_permiso en el listado si el token no trae registro:leer', function (Rol $rol) {
    listarParejas(usuarioConRol($rol), habilidades: [])->assertForbidden()->assertJsonPath('codigo', 'sin_permiso');
})->with(rolesComoDataset(ROLES_QUE_CONSULTAN_PAREJAS));

it('responde 401 no_autenticado en el listado sin token', function () {
    $this->getJson('/api/v1/parejas')->assertUnauthorized()->assertJsonPath('codigo', 'no_autenticado');
});

it('devuelve al perfil completo estos campos, sin los del detalle ni el id', function () {
    $this->travelTo('2027-02-05 22:15:00');
    $mesa = mesasDeUnConcurso2027()['juvenil'];
    $capturador = User::factory()->capturador($mesa)->create(['nombre' => 'Capturador Juvenil']);
    $pareja = parejaDeMesa($mesa, [
        'folio' => 'NF27-00001', 'municipio' => 'Huejutla de Reyes', 'grupo' => 'Grupo Xochitl', 'telefono' => '000 123 4567',
        'observaciones' => 'Falta una foto.', 'registrada_por' => $capturador->id,
    ]);

    $response = listarParejas($capturador);

    $response->assertOk()->assertExactJson([
        'data' => [[
            'folio' => 'NF27-00001',
            'estado' => 'activa',
            'estado_inscripcion' => 'registrada',
            'estilo' => ['clave' => $pareja->estilo?->clave, 'nombre' => $pareja->estilo?->nombre],
            'categoria' => ['clave' => 'juvenil', 'nombre' => 'Juvenil'],
            'numero_tarjeta' => $pareja->tarjeta?->numero,
            'mesa' => 'Mesa Juvenil',
            'municipio' => 'Huejutla de Reyes',
            'grupo' => 'Grupo Xochitl',
            'telefono' => '000 123 4567',
            'integrantes' => [
                ['posicion' => 1, 'nombres' => 'Ana Sofía', 'apellido_paterno' => 'Hernández', 'apellido_materno' => 'Ruiz', 'nombre_completo' => 'Ana Sofía Hernández Ruiz', 'edad' => 13],
                ['posicion' => 2, 'nombres' => 'Luis', 'apellido_paterno' => 'Martínez', 'apellido_materno' => null, 'nombre_completo' => 'Luis Martínez', 'edad' => 14],
            ],
            'registrada_at' => '2027-02-05T22:15:00Z',
            'registrada_por' => 'Capturador Juvenil',
        ]],
        'meta' => ['total' => 1, 'total_filtrado' => 1, 'pagina' => 1, 'por_pagina' => 25, 'paginas' => 1],
    ]);
});

it('da telefono y registrada_por solo al perfil completo', function (Rol $rol, array $esperados) {
    $mesa = mesasDeUnConcurso2027()['juvenil'];
    parejaDeMesa($mesa, ['telefono' => '000 123 4567']);
    $usuario = $rol === Rol::Capturador ? User::factory()->capturador($mesa)->create() : usuarioConRol($rol);

    $campos = array_keys(listarParejas($usuario)->assertOk()->json('data.0'));

    expect(array_values(array_intersect(['telefono', 'registrada_por'], $campos)))->toBe($esperados);
})->with([
    'capturador' => [Rol::Capturador, ['telefono', 'registrada_por']],
    'encargado_evento' => [Rol::EncargadoEvento, ['telefono', 'registrada_por']],
    'auditor' => [Rol::Auditor, ['telefono', 'registrada_por']],
    'organizador' => [Rol::Organizador, []],
    'cobrador' => [Rol::Cobrador, []],
]);

it('no deja guardar el listado en caché', function (array $parametros, int $estado) {
    $response = listarParejas(usuarioConRol(Rol::EncargadoEvento), $parametros);

    $response->assertStatus($estado);
    expect($response->headers->get('Cache-Control'))->toContain('no-store');
})->with([
    'la lista' => [[], 200],
    'un error de validación' => [['page' => 0], 422],
]);

// --- Paginación -----------------------------------------------------------------------------------------

it('pagina de 25 en 25 por defecto y cuenta las páginas', function () {
    $mesa = mesasDeUnConcurso2027()['juvenil'];
    Pareja::factory()->count(26)->enMesa($mesa)->create();
    $encargado = usuarioConRol(Rol::EncargadoEvento);

    listarParejas($encargado)->assertOk()->assertJsonCount(25, 'data')
        ->assertJsonPath('meta', ['total' => 26, 'total_filtrado' => 26, 'pagina' => 1, 'por_pagina' => 25, 'paginas' => 2]);
    listarParejas($encargado, ['page' => 2])->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('meta.pagina', 2);
});

it('responde 200 sin datos y con la meta correcta después de la última página', function (int $pagina) {
    Pareja::factory()->count(3)->enMesa(mesasDeUnConcurso2027()['juvenil'])->create();

    $response = listarParejas(usuarioConRol(Rol::EncargadoEvento), ['page' => $pagina, 'per_page' => 2]);

    $response->assertOk()->assertJsonPath('data', [])
        ->assertJsonPath('meta', ['total' => 3, 'total_filtrado' => 3, 'pagina' => $pagina, 'por_pagina' => 2, 'paginas' => 2]);
})->with(['la siguiente' => [3], 'el mayor entero' => [PHP_INT_MAX]]);

it('responde 200 con 0 páginas si no hay parejas', function () {
    listarParejas(usuarioConRol(Rol::EncargadoEvento))->assertOk()
        ->assertExactJson(['data' => [], 'meta' => ['total' => 0, 'total_filtrado' => 0, 'pagina' => 1, 'por_pagina' => 25, 'paginas' => 0]]);
});

it('acepta los límites de per_page', function (int $porPagina) {
    listarParejas(usuarioConRol(Rol::EncargadoEvento), ['per_page' => $porPagina])->assertOk()->assertJsonPath('meta.por_pagina', $porPagina);
})->with([1, 100]);

it('toma un parámetro vacío como no enviado', function () {
    parejaDeMesa(mesasDeUnConcurso2027()['juvenil']);

    $response = listarParejas(usuarioConRol(Rol::EncargadoEvento), array_fill_keys(
        ['page', 'per_page', 'q', 'estilo', 'categoria', 'mesa', 'estado', 'estado_inscripcion', 'categoria_origen', 'orden'], '',
    ));

    $response->assertOk()->assertJsonPath('meta', ['total' => 1, 'total_filtrado' => 1, 'pagina' => 1, 'por_pagina' => 25, 'paginas' => 1]);
});

it('rechaza con 422 validacion un parámetro inválido, sin corregirlo ni dar 500', function (string $parametro, mixed $valor, string $mensaje) {
    mesasDeUnConcurso2027();

    $response = listarParejas(usuarioConRol(Rol::EncargadoEvento), [$parametro => $valor]);

    $response->assertUnprocessable()->assertJsonPath('codigo', 'validacion')->assertJsonPath("errores.{$parametro}.0", $mensaje);
})->with([
    'page 0' => ['page', 0, 'La primera página es la 1.'],
    'page negativa' => ['page', -1, 'La primera página es la 1.'],
    'page no numérica' => ['page', 'dos', 'La página debe ser un número entero.'],
    'page decimal' => ['page', '1.5', 'La página debe ser un número entero.'],
    'page que no cabe en un entero' => ['page', '99999999999999999999', 'La página debe ser un número entero.'],
    'page como arreglo' => ['page', ['1'], 'La página debe ser un número entero.'],
    'per_page 0' => ['per_page', 0, 'El tamaño de página debe estar entre 1 y 100.'],
    'per_page 101' => ['per_page', 101, 'El tamaño de página debe estar entre 1 y 100.'],
    'per_page no numérico' => ['per_page', 'todas', 'El tamaño de página debe ser un número entero.'],
    'q de 101 caracteres' => ['q', str_repeat('ñ', 101), 'La búsqueda no puede tener más de 100 caracteres.'],
    'q como arreglo' => ['q', ['ana'], 'La búsqueda debe ser texto.'],
    'q con un byte nulo' => ['q', "ana\0lopez", 'Hay caracteres invisibles o de control en la búsqueda (como tabuladores, saltos de línea o espacios de ancho cero); quítalos.'],
    'q que no es UTF-8' => ['q', "ana\xFFlopez", 'Hay caracteres invisibles o de control en la búsqueda (como tabuladores, saltos de línea o espacios de ancho cero); quítalos.'],
    'estilo que no existe' => ['estilo', 'vals', 'El estilo no está en el catálogo.'],
    'categoria que no existe' => ['categoria', 'senior', 'La categoría no está en el catálogo.'],
    'categoria que no es UTF-8' => ['categoria', "juvenil\xFFx", 'Hay caracteres invisibles o de control en la categoría (como tabuladores, saltos de línea o espacios de ancho cero); quítalos.'],
    'mesa que no existe' => ['mesa', 999999, 'La mesa no existe.'],
    'mesa por nombre' => ['mesa', 'Mesa Juvenil', 'La mesa se identifica por su id (número entero).'],
    'estado desconocido' => ['estado', 'anulada', 'El estado debe ser uno de: activa, inactiva.'],
    'estado como arreglo' => ['estado', ['activa'], 'El estado debe ser uno de: activa, inactiva.'],
    'estado_inscripcion desconocido' => ['estado_inscripcion', 'lista', 'El estado de la inscripción debe ser uno de: preregistrada, registrada, documentos_verificados, hoja_impresa, confirmada, pagada.'],
    'categoria_origen desconocido' => ['categoria_origen', 'jurado', 'El origen de la categoría debe ser uno de: sistema, capturador.'],
]);

// --- Orden ----------------------------------------------------------------------------------------------

it('ordena por cada columna, ascendente y descendente, con las parejas sin el dato al final', function (string $columna, array $ascendente, array $descendente) {
    $mesas = mesasDeUnConcurso2027();
    $concurso = ['concurso_id' => $mesas['juvenil']->concurso_id];
    $huasteco = Estilo::factory()->create([...$concurso, 'clave' => 'huasteco', 'nombre' => 'Huasteco'])->id;
    $arribeno = Estilo::factory()->create([...$concurso, 'clave' => 'arribeno', 'nombre' => 'Arribeño'])->id;
    $tarjeta20 = Tarjeta::factory()->create([...$concurso, 'numero' => 20])->id;
    $tarjeta100 = Tarjeta::factory()->create([...$concurso, 'numero' => 100])->id;

    $this->travelTo('2027-02-05 10:00:00');
    parejaDeMesa($mesas['adulto'], ['folio' => 'P-1', 'tarjeta_id' => $tarjeta100, 'estilo_id' => $huasteco, 'municipio' => 'Álamo']);
    $this->travelTo('2027-02-05 11:00:00');
    parejaDeMesa($mesas['infantil'], ['folio' => 'P-2', 'tarjeta_id' => $tarjeta20, 'estilo_id' => $arribeno, 'municipio' => 'zacualtipán']);
    $this->travelTo('2027-02-05 12:00:00');
    Pareja::factory()->create([
        ...$concurso, 'folio' => 'P-3', 'estilo_id' => $huasteco, 'municipio' => 'Huejutla', 'estado_inscripcion' => EstadoInscripcion::Preregistrada,
        'tarjeta_id' => null, 'mesa_id' => null, 'categoria_id' => null, 'categoria_calculada_id' => null,
    ]);
    $encargado = usuarioConRol(Rol::EncargadoEvento);

    expect(foliosDe(listarParejas($encargado, ['orden' => $columna])))->toBe($ascendente)
        ->and(foliosDe(listarParejas($encargado, ['orden' => "-{$columna}"])))->toBe($descendente);
})->with([
    'folio' => ['folio', ['P-1', 'P-2', 'P-3'], ['P-3', 'P-2', 'P-1']],
    'numero_tarjeta, como número' => ['numero_tarjeta', ['P-2', 'P-1', 'P-3'], ['P-1', 'P-2', 'P-3']],
    'categoria, por edad' => ['categoria', ['P-2', 'P-1', 'P-3'], ['P-1', 'P-2', 'P-3']],
    'estilo; empate por folio' => ['estilo', ['P-2', 'P-1', 'P-3'], ['P-3', 'P-1', 'P-2']],
    'municipio, sin acentos ni mayúsculas' => ['municipio', ['P-1', 'P-3', 'P-2'], ['P-2', 'P-3', 'P-1']],
    'registrada_at' => ['registrada_at', ['P-1', 'P-2', 'P-3'], ['P-3', 'P-2', 'P-1']],
]);

it('ordena por defecto de la más reciente a la más antigua', function () {
    $mesa = mesasDeUnConcurso2027()['juvenil'];
    foreach (['P-2' => '10:00', 'P-1' => '11:00', 'P-3' => '09:00'] as $folio => $hora) {
        $this->travelTo("2027-02-05 {$hora}:00");
        parejaDeMesa($mesa, ['folio' => $folio]);
    }

    expect(foliosDe(listarParejas(usuarioConRol(Rol::EncargadoEvento))))->toBe(['P-1', 'P-2', 'P-3']);
});

it('no repite ni salta parejas entre páginas cuando todas empatan', function () {
    $this->travelTo('2027-02-05 10:00:00');
    $mesa = mesasDeUnConcurso2027()['juvenil'];
    foreach (['P-3', 'P-1', 'P-5', 'P-2', 'P-4'] as $folio) {
        parejaDeMesa($mesa, ['folio' => $folio]);
    }
    $encargado = usuarioConRol(Rol::EncargadoEvento);

    $folios = collect([1, 2, 3])->flatMap(fn (int $pagina) => foliosDe(listarParejas($encargado, ['page' => $pagina, 'per_page' => 2])))->all();

    expect($folios)->toBe(['P-5', 'P-4', 'P-3', 'P-2', 'P-1']);
});

it('rechaza con 422 un orden fuera de la lista blanca', function (mixed $orden) {
    $response = listarParejas(usuarioConRol(Rol::EncargadoEvento), ['orden' => $orden]);

    $response->assertUnprocessable()->assertJsonPath('codigo', 'validacion')
        ->assertJsonPath('errores.orden.0', 'Ordena por folio, numero_tarjeta, categoria, estilo, municipio, registrada_at; con - al inicio, descendente.');
})->with([
    'una columna que no se ordena' => ['telefono'],
    'una columna interna' => ['id'],
    'doble signo' => ['--folio'],
    'dirección en texto' => ['folio desc'],
    'dos columnas' => ['folio,municipio'],
    'SQL' => ['folio; drop table parejas'],
    'una subconsulta' => ['(select password from users limit 1)'],
    'un arreglo' => [['folio']],
]);

// --- Búsqueda -------------------------------------------------------------------------------------------

it('busca sin distinguir mayúsculas ni acentos en el folio, la tarjeta, el municipio, el grupo y el nombre completo', function (string $busqueda) {
    $mesa = mesasDeUnConcurso2027()['juvenil'];
    $tarjeta = Tarjeta::factory()->deMesa($mesa)->create(['numero' => 318]);
    parejaConNombre($mesa, 'NF27-00045', 'Ana María', 'López', 'Ruiz', ['municipio' => 'Tlanchinol de Juárez', 'grupo' => 'Flor de Cempoalxóchitl', 'tarjeta_id' => $tarjeta->id]);
    parejaConNombre($mesa, 'NF27-00072', 'Carmen', 'Olvera', 'Nieto', ['municipio' => 'Molango', 'grupo' => 'Los Ñandúes']);

    $response = listarParejas(usuarioConRol(Rol::EncargadoEvento), ['q' => $busqueda]);

    expect(foliosDe($response))->toBe(['NF27-00045']);
    $response->assertJsonPath('meta.total', 2)->assertJsonPath('meta.total_filtrado', 1);
})->with([
    'nombre y apellido sin acento' => ['ana lopez'],
    'nombre completo' => ['Ana María López Ruiz'],
    'apellidos en mayúsculas' => ['LÓPEZ RUIZ'],
    'palabras en otro orden' => ['ruiz ana'],
    'parte de una palabra' => ['lope'],
    'espacios de más' => ['  ana    lopez  '],
    'acento escrito con un carácter combinado' => ["lo\u{301}pez"],
    'nombre y municipio' => ['ana tlanchinol'],
    'municipio sin acento' => ['juarez'],
    'grupo' => ['cempoalxochitl'],
    'folio completo' => ['nf27-00045'],
    'final del folio' => ['00045'],
    'número de tarjeta' => ['318'],
]);

it('busca también en el segundo integrante y toma la eñe como n', function () {
    $mesa = mesasDeUnConcurso2027()['juvenil'];
    $pareja = parejaConNombre($mesa, 'P-1', 'Ana', 'López');
    $pareja->integrantes()->where('posicion', 2)->update(['nombres' => 'Íñigo', 'apellido_paterno' => 'Muñoz']);
    parejaConNombre($mesa, 'P-2', 'Carmen', 'Olvera');

    expect(foliosDe(listarParejas(usuarioConRol(Rol::EncargadoEvento), ['q' => 'inigo munoz'])))->toBe(['P-1']);
});

it('exige todas las palabras de la búsqueda', function () {
    $mesa = mesasDeUnConcurso2027()['juvenil'];
    parejaConNombre($mesa, 'P-1', 'Ana', 'López');
    parejaConNombre($mesa, 'P-2', 'Ana', 'Olvera');

    listarParejas(usuarioConRol(Rol::EncargadoEvento), ['q' => 'ana perez'])->assertOk()
        ->assertJsonPath('data', [])
        ->assertJsonPath('meta', ['total' => 2, 'total_filtrado' => 0, 'pagina' => 1, 'por_pagina' => 25, 'paginas' => 0]);
});

it('busca los comodines y las comillas tal cual', function (string $busqueda, array $esperados) {
    $mesa = mesasDeUnConcurso2027()['juvenil'];
    parejaConNombre($mesa, 'P-1', 'Ana', 'López', atributos: ['grupo' => '100% Huasteco']);
    parejaConNombre($mesa, 'P-2', 'Carmen', 'Olvera', atributos: ['grupo' => 'Los_Halcones']);
    parejaConNombre($mesa, 'P-3', 'Rosa', "D'Angelo", atributos: ['grupo' => 'Norte\\Sur']);

    expect(foliosDe(listarParejas(usuarioConRol(Rol::EncargadoEvento), ['q' => $busqueda, 'orden' => 'folio'])))->toBe($esperados);
})->with([
    '%' => ['%', ['P-1']],
    '_' => ['_', ['P-2']],
    'barra invertida' => ['\\', ['P-3']],
    'el % no es comodín' => ['a%a', []],
    'el _ no es comodín' => ['_na', []],
    'comilla' => ["d'angelo", ['P-3']],
    'SQL' => ["' or 1=1 --", []],
]);

it('no busca en datos que no todos los perfiles ven', function (string $busqueda) {
    $mesa = mesasDeUnConcurso2027()['juvenil'];
    $capturador = User::factory()->capturador($mesa)->create(['nombre' => 'Nombre Reservado']);
    parejaDeMesa($mesa, ['telefono' => '000 987 6543', 'observaciones' => 'Nota confidencial', 'registrada_por' => $capturador->id]);

    listarParejas(usuarioConRol(Rol::Cobrador), ['q' => $busqueda])->assertOk()
        ->assertJsonPath('meta.total', 1)->assertJsonPath('meta.total_filtrado', 0);
})->with(['teléfono' => ['6543'], 'observaciones' => ['confidencial'], 'quién registró' => ['reservado']]);

it('no revela con la búsqueda ni los filtros parejas fuera del alcance del usuario', function (Closure $parametros) {
    $mesas = mesasDeUnConcurso2027();
    parejaConNombre($mesas['juvenil'], 'JUV-1', 'Ana', 'López');
    parejaDeMesa($mesas['juvenil'], ['folio' => 'JUV-BAJA', 'municipio' => 'Xochiatipan'], Pareja::factory()->inactiva());
    parejaConNombre($mesas['infantil'], 'INF-1', 'Berta', 'Ajena');
    $capturador = User::factory()->capturador($mesas['juvenil'])->create();

    $response = listarParejas($capturador, $parametros($mesas));

    $response->assertOk()->assertJsonPath('data', [])->assertJsonPath('meta.total', 1)->assertJsonPath('meta.total_filtrado', 0);
})->with([
    'el nombre en otra mesa' => [fn () => ['q' => 'berta ajena']],
    'el folio de otra mesa' => [fn () => ['q' => 'INF-1']],
    'la mesa ajena' => [fn (array $mesas) => ['mesa' => $mesas['infantil']->id]],
    'el municipio de una dada de baja' => [fn () => ['q' => 'xochiatipan']],
    'estado inactiva' => [fn () => ['estado' => 'inactiva']],
]);

it('ignora los parámetros con los que un capturador intentaría cambiar de mesa', function () {
    $mesas = mesasDeUnConcurso2027();
    parejaDeMesa($mesas['juvenil'], ['folio' => 'JUV-1']);
    parejaDeMesa($mesas['infantil'], ['folio' => 'INF-1']);
    $capturador = User::factory()->capturador($mesas['juvenil'])->create();

    expect(foliosDe(listarParejas($capturador, ['mesa_id' => $mesas['infantil']->id, 'usuario' => 1])))->toBe(['JUV-1']);
});

// --- Filtros --------------------------------------------------------------------------------------------

it('filtra por cada campo y cuenta lo filtrado aparte del total', function (Closure $parametros, array $esperados) {
    $mesas = mesasDeUnConcurso2027();
    $huasteco = Estilo::factory()->create(['concurso_id' => $mesas['juvenil']->concurso_id, 'clave' => 'huasteco', 'nombre' => 'Huasteco'])->id;
    parejaDeMesa($mesas['juvenil'], ['folio' => 'P-1', 'estilo_id' => $huasteco]);
    // Registrada en la mesa Juvenil, pero en la categoría Adulto, que eligió el capturador.
    parejaDeMesa($mesas['juvenil'], [
        'folio' => 'P-2', 'categoria_id' => $mesas['adulto']->categoria_id, 'categoria_calculada_id' => $mesas['juvenil']->categoria_id,
        'categoria_origen' => OrigenCategoria::Capturador, 'categoria_observacion' => 'Presentaron acta.',
    ]);
    parejaDeMesa($mesas['adulto'], ['folio' => 'P-3', 'estado_inscripcion' => EstadoInscripcion::Confirmada]);
    parejaDeMesa($mesas['adulto'], ['folio' => 'P-4', 'estilo_id' => $huasteco], Pareja::factory()->inactiva());

    $response = listarParejas(usuarioConRol(Rol::EncargadoEvento), ['orden' => 'folio', ...$parametros($mesas)]);

    expect(foliosDe($response))->toBe($esperados);
    $response->assertJsonPath('meta.total', 4)->assertJsonPath('meta.total_filtrado', count($esperados));
})->with([
    'estilo, sin distinguir mayúsculas' => [fn () => ['estilo' => 'HuasTeco'], ['P-1', 'P-4']],
    'categoría vigente' => [fn () => ['categoria' => 'adulto'], ['P-2', 'P-3', 'P-4']],
    'mesa donde se registró' => [fn (array $mesas) => ['mesa' => $mesas['juvenil']->id], ['P-1', 'P-2']],
    'estado' => [fn () => ['estado' => 'inactiva'], ['P-4']],
    'estado_inscripcion' => [fn () => ['estado_inscripcion' => 'confirmada'], ['P-3']],
    'categoria_origen' => [fn () => ['categoria_origen' => 'capturador'], ['P-2']],
    'combinados' => [fn () => ['estilo' => 'huasteco', 'categoria' => 'adulto', 'estado' => 'inactiva'], ['P-4']],
    'combinados con búsqueda' => [fn () => ['categoria' => 'adulto', 'q' => 'p-3'], ['P-3']],
    'combinados sin resultados' => [fn () => ['estilo' => 'huasteco', 'categoria_origen' => 'capturador'], []],
]);

// --- Consultas ------------------------------------------------------------------------------------------

it('hace el mismo número de consultas con 2 parejas que con 40, sin pasar del máximo', function (Rol $rol) {
    $mesa = mesasDeUnConcurso2027()['juvenil'];
    $usuario = $rol === Rol::Capturador ? User::factory()->capturador($mesa)->create() : usuarioConRol($rol);
    $token = tokenDe($usuario);
    $url = '/api/v1/parejas?'.http_build_query([
        'per_page' => 100, 'q' => 'ana hernandez', 'categoria' => 'juvenil', 'mesa' => $mesa->id, 'estado' => 'activa', 'orden' => 'estilo',
    ]);
    $consultas = function (int $esperadas) use ($token, $url): int {
        app('auth')->forgetGuards();
        // En otro segundo que la petición anterior: Sanctum solo guarda el último uso del token si cambió.
        $this->travel(1)->minutes();
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->withToken($token)->getJson($url)->assertOk()->assertJsonCount($esperadas, 'data');
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    };
    foreach (range(1, 2) as $_) {
        parejaDeMesa($mesa);
    }
    $conDos = $consultas(2);
    foreach (range(1, 38) as $_) {
        parejaDeMesa($mesa);
    }

    $conCuarenta = $consultas(40);

    // Token, usuario y último uso del token (3); la validación de categoría y mesa (2); los dos totales y la
    // página (3); y una por relación: estilo, categoría, tarjeta, mesa, integrantes y quién registró (6).
    expect($conCuarenta)->toBe($conDos)->toBeLessThanOrEqual(14);
})->with(['perfil completo' => [Rol::EncargadoEvento], 'perfil reducido' => [Rol::Organizador], 'capturador' => [Rol::Capturador]]);
