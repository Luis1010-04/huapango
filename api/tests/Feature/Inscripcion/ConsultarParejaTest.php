<?php

use App\Enums\OrigenCategoria;
use App\Enums\Rol;
use App\Models\Pareja;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;

/*
 * GET /api/v1/parejas/{folio} (docs/API.md §4.3): el capturador ve las de su mesa; ENC, ORG, AUD y COB,
 * todas, y solo ENC y AUD las dadas de baja. Lo que un rol no alcanza responde 404, como un folio que no
 * existe. ORG y COB reciben el perfil reducido.
 */

/** Campos del detalle que no ven ORG ni COB. */
const CAMPOS_SOLO_DEL_PERFIL_COMPLETO = ['telefono', 'registrada_por', 'categoria_observacion', 'observaciones'];

const CAMPOS_DEL_INTEGRANTE_SOLO_DEL_PERFIL_COMPLETO = ['documentos', 'firma_tutor'];

/**
 * @param  list<string>|null  $habilidades
 */
function verPareja(User $usuario, string $folio, ?array $habilidades = null): TestResponse
{
    app('auth')->forgetGuards();

    return test()->withToken(tokenDe($usuario, $habilidades))->getJson("/api/v1/parejas/{$folio}");
}

it('devuelve todos los datos de la pareja al capturador de su mesa', function () {
    $mesas = mesasDeUnConcurso2027();
    $capturador = User::factory()->capturador($mesas['juvenil'])->create(['nombre' => 'Capturador Juvenil']);
    $this->travelTo('2027-02-05 22:15:00');
    $pareja = parejaDeMesa($mesas['juvenil'], [
        'folio' => 'NF27-00001',
        'categoria_id' => $mesas['adulto']->categoria_id,
        'categoria_calculada_id' => $mesas['juvenil']->categoria_id,
        'categoria_origen' => OrigenCategoria::Capturador,
        'categoria_observacion' => 'Presentaron acta.',
        'promedio_edad' => '13.50',
        'diferencia_edad' => 1,
        'municipio' => 'Huejutla de Reyes',
        'grupo' => 'Grupo Xochitl',
        'telefono' => '000 123 4567',
        'observaciones' => 'Falta una foto.',
        'registrada_por' => $capturador->id,
    ]);
    $pareja->integrantes()->where('posicion', 1)->update(['doc_acta' => true, 'doc_foto' => true, 'firma_tutor' => true]);

    $response = verPareja($capturador, 'NF27-00001');

    $juvenil = ['clave' => 'juvenil', 'nombre' => 'Juvenil'];
    $response->assertOk()->assertExactJson(['data' => [
        'folio' => 'NF27-00001',
        'estado' => 'activa',
        'estado_inscripcion' => 'registrada',
        'estilo' => ['clave' => $pareja->estilo?->clave, 'nombre' => $pareja->estilo?->nombre],
        'categoria' => ['clave' => 'adulto', 'nombre' => 'Adulto'],
        'categoria_calculada' => $juvenil,
        'categoria_origen' => 'capturador',
        'categoria_observacion' => 'Presentaron acta.',
        'promedio_edad' => 13.5,
        'diferencia_edad' => 1,
        'numero_tarjeta' => $pareja->tarjeta?->numero,
        'mesa' => 'Mesa Juvenil',
        'municipio' => 'Huejutla de Reyes',
        'grupo' => 'Grupo Xochitl',
        'telefono' => '000 123 4567',
        'observaciones' => 'Falta una foto.',
        'integrantes' => [
            [
                'posicion' => 1, 'nombres' => 'Ana Sofía', 'apellido_paterno' => 'Hernández', 'apellido_materno' => 'Ruiz',
                'nombre_completo' => 'Ana Sofía Hernández Ruiz', 'edad' => 13, 'categoria' => $juvenil,
                'documentos' => ['acta' => true, 'curp' => false, 'ine' => false, 'foto' => true], 'firma_tutor' => true,
            ],
            [
                'posicion' => 2, 'nombres' => 'Luis', 'apellido_paterno' => 'Martínez', 'apellido_materno' => null,
                'nombre_completo' => 'Luis Martínez', 'edad' => 14, 'categoria' => $juvenil,
                'documentos' => ['acta' => false, 'curp' => false, 'ine' => false, 'foto' => false], 'firma_tutor' => false,
            ],
        ],
        'registrada_at' => '2027-02-05T22:15:00Z',
        'registrada_por' => 'Capturador Juvenil',
    ]]);
});

it('da a cada rol el perfil que le toca: los campos del perfil completo no aparecen en el reducido', function (Rol $rol, bool $completo) {
    $mesa = mesasDeUnConcurso2027()['juvenil'];
    $pareja = parejaDeMesa($mesa, ['telefono' => '000 123 4567', 'observaciones' => 'Falta una foto.']);
    $usuario = $rol === Rol::Capturador ? User::factory()->capturador($mesa)->create() : usuarioConRol($rol);

    $datos = verPareja($usuario, (string) $pareja->folio)->assertOk()->json('data');

    expect(array_values(array_intersect(CAMPOS_SOLO_DEL_PERFIL_COMPLETO, array_keys($datos))))
        ->toBe($completo ? CAMPOS_SOLO_DEL_PERFIL_COMPLETO : []);
    foreach ($datos['integrantes'] as $integrante) {
        expect(array_values(array_intersect(CAMPOS_DEL_INTEGRANTE_SOLO_DEL_PERFIL_COMPLETO, array_keys($integrante))))
            ->toBe($completo ? CAMPOS_DEL_INTEGRANTE_SOLO_DEL_PERFIL_COMPLETO : []);
    }
})->with([
    'capturador: completo' => [Rol::Capturador, true],
    'encargado_evento: completo' => [Rol::EncargadoEvento, true],
    'auditor: completo' => [Rol::Auditor, true],
    'organizador: reducido' => [Rol::Organizador, false],
    'cobrador: reducido' => [Rol::Cobrador, false],
]);

it('nunca muestra el id ni el uuid', function () {
    $pareja = parejaDeMesa(mesasDeUnConcurso2027()['juvenil']);

    $response = verPareja(usuarioConRol(Rol::EncargadoEvento), (string) $pareja->folio);

    $response->assertOk()->assertJsonMissingPath('data.id')->assertJsonMissingPath('data.uuid');
    expect($response->getContent())->not->toContain((string) $pareja->uuid);
});

it('responde 404 no_encontrado al capturador si la pareja es de otra mesa, igual que si el folio no existe', function () {
    $mesas = mesasDeUnConcurso2027();
    $ajena = parejaDeMesa($mesas['infantil']);
    $capturador = User::factory()->capturador($mesas['juvenil'])->create();

    $deOtraMesa = verPareja($capturador, (string) $ajena->folio);
    $inexistente = verPareja($capturador, 'NF27-99999');

    $deOtraMesa->assertNotFound()->assertJsonPath('codigo', 'no_encontrado');
    expect($deOtraMesa->json())->toBe($inexistente->json())
        ->and($inexistente->status())->toBe(404);
});

it('muestra una pareja dada de baja solo a ENC y AUD; a los demás les responde 404', function (Rol $rol, int $estado) {
    $mesa = mesasDeUnConcurso2027()['juvenil'];
    $pareja = parejaDeMesa($mesa, factory: Pareja::factory()->inactiva());
    $usuario = $rol === Rol::Capturador ? User::factory()->capturador($mesa)->create() : usuarioConRol($rol);

    $response = verPareja($usuario, (string) $pareja->folio);

    $response->assertStatus($estado);
    expect($response->json($estado === 200 ? 'data.estado' : 'codigo'))->toBe($estado === 200 ? 'inactiva' : 'no_encontrado');
})->with([
    'encargado_evento' => [Rol::EncargadoEvento, 200],
    'auditor' => [Rol::Auditor, 200],
    'capturador, aunque sea de su mesa' => [Rol::Capturador, 404],
    'organizador' => [Rol::Organizador, 404],
    'cobrador' => [Rol::Cobrador, 404],
]);

it('responde 403 sin_permiso a JUR, MC y ADT', function (Rol $rol) {
    $pareja = parejaDeMesa(mesasDeUnConcurso2027()['juvenil']);

    verPareja(usuarioConRol($rol), (string) $pareja->folio)->assertForbidden()->assertJsonPath('codigo', 'sin_permiso');
})->with(rolesComoDataset(ROLES_SIN_CONSULTA_DE_PAREJAS));

it('responde 403 sin_permiso si el token no trae registro:leer', function (Rol $rol) {
    $pareja = parejaDeMesa(mesasDeUnConcurso2027()['juvenil']);

    verPareja(usuarioConRol($rol), (string) $pareja->folio, habilidades: [])->assertForbidden()->assertJsonPath('codigo', 'sin_permiso');
})->with(rolesComoDataset(ROLES_QUE_CONSULTAN_PAREJAS));

it('responde 401 no_autenticado sin token', function () {
    $pareja = parejaDeMesa(mesasDeUnConcurso2027()['juvenil']);

    $this->getJson("/api/v1/parejas/{$pareja->folio}")->assertUnauthorized()->assertJsonPath('codigo', 'no_autenticado');
});

it('responde 404 o 400, nunca 500, con un folio que no tiene forma de folio', function (string $folio, int $estado) {
    verPareja(usuarioConRol(Rol::EncargadoEvento), $folio)->assertStatus($estado);
})->with([
    'bytes que no son UTF-8 (lo rechaza Laravel antes de la ruta)' => ['%FF%FE', 400],
    'byte nulo' => ['NF27%00', 404],
    'SQL' => ["NF27'%20OR%201=1", 404],
    'muy largo' => [str_repeat('9', 500), 404],
]);

it('no se guarda en caché', function (string $caso, int $estado) {
    $mesas = mesasDeUnConcurso2027();
    $pareja = parejaDeMesa($mesas['infantil']);
    $usuario = match ($caso) {
        'visible' => usuarioConRol(Rol::EncargadoEvento),
        'de otra mesa' => User::factory()->capturador($mesas['juvenil'])->create(),
        default => usuarioConRol(Rol::Jurado),
    };

    $response = verPareja($usuario, (string) $pareja->folio);

    $response->assertStatus($estado);
    expect($response->headers->get('Cache-Control'))->toContain('no-store');
})->with([
    ['visible', 200],
    ['de otra mesa', 404],
    ['sin permiso', 403],
]);

it('lee el detalle con un número fijo de consultas', function () {
    $pareja = parejaDeMesa(mesasDeUnConcurso2027()['juvenil']);
    $token = tokenDe(usuarioConRol(Rol::EncargadoEvento));
    DB::enableQueryLog();

    $this->withToken($token)->getJson("/api/v1/parejas/{$pareja->folio}")->assertOk();

    // Token, usuario y último uso del token (3); la pareja (1); y una por relación: estilo, categoría,
    // categoría calculada, tarjeta, mesa, integrantes, la categoría de los integrantes y quién registró (8).
    expect(count(DB::getQueryLog()))->toBeLessThanOrEqual(12);
});
