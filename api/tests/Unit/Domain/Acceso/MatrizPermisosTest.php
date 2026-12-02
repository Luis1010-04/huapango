<?php

use App\Domain\Acceso\MatrizPermisos;
use App\Domain\Acceso\Permiso;
use App\Enums\Accion;
use App\Enums\Modulo;
use App\Enums\Rol;
use Tests\Support\LectorMatrizSrs;

/*
 * La tabla central de permisos debe ser la matriz de docs/SRS.md §7, celda por celda. Si el SRS
 * cambia, esta prueba falla hasta que la tabla se actualice en el mismo PR.
 *
 * docs/ vive en la raíz del monorepo, fuera de api/. En Docker, el servicio app lo monta de solo
 * lectura en /var/www/docs (docker-compose.yml); en CI está en el checkout.
 */

/**
 * Sección §7 mínima con el encabezado y las filas dados.
 */
function seccionDeMatriz(string $encabezado, string ...$filas): string
{
    return implode("\n", [
        '## 6. Reglas de negocio',
        '',
        LectorMatrizSrs::TITULO.' (mínimo privilegio)',
        '',
        'Leyenda: **V** ver · **C** crear/capturar.',
        '',
        $encabezado,
        '|---|---|---|---|---|---|---|---|---|',
        ...$filas,
        '',
        '## 8. Requerimientos no funcionales',
    ]);
}

const ENCABEZADO_SRS = '| Módulo | ADT | ENC | ORG | AUD | JUR | MC | CAP | COB |';

test('la tabla central coincide celda por celda con la matriz de docs/SRS.md §7', function () {
    $ruta = dirname(__DIR__, 5).'/docs/SRS.md';
    expect(is_file($ruta))->toBeTrue(
        "No encuentro {$ruta}. En Docker, el servicio app monta ./docs en /var/www/docs (ver docker-compose.yml): "
        .'recrea el contenedor con `make down && make up`.',
    );

    $srs = LectorMatrizSrs::leer((string) file_get_contents($ruta));

    $tabla = [];
    foreach (Modulo::cases() as $modulo) {
        foreach (Rol::cases() as $rol) {
            $tabla[$modulo->clave()][$rol->value] = implode(',', array_map(
                fn (Accion $accion) => $accion->letra(),
                MatrizPermisos::acciones($rol, $modulo),
            ));
        }
    }

    expect($tabla)->toEqual($srs);
});

test('el lector de la matriz ignora las notas entre paréntesis, aunque traigan comas y dos puntos', function () {
    $matriz = LectorMatrizSrs::leer(seccionDeMatriz(
        ENCABEZADO_SRS,
        '| M10 Cálculo y ranking | V,E (con motivo) | V (solo lo que necesita la captura: estilos, cuota y su mesa) | — (solo estado de hojas) | V,C,A | — | — | V,C,E (su mesa) | — |',
    ));

    expect($matriz)->toBe(['M10' => [
        'administrador_tecnico' => 'V,E',
        'encargado_evento' => 'V',
        'organizador' => '',
        'auditor' => 'V,C,A',
        'jurado' => '',
        'maestro_ceremonia' => '',
        'capturador' => 'V,C,E',
        'cobrador' => '',
    ]]);
});

test('el lector de la matriz falla con un mensaje claro si cambia el formato de la tabla', function (string $markdown, string $mensaje) {
    expect(fn () => LectorMatrizSrs::leer($markdown))
        ->toThrow(RuntimeException::class, $mensaje);
})->with([
    'sin la sección §7' => [
        "## 7. Permisos\n\n".ENCABEZADO_SRS,
        'no encuentro el título «## 7. Matriz de permisos»',
    ],
    'sin filas' => [
        seccionDeMatriz(ENCABEZADO_SRS),
        'no encuentro la tabla',
    ],
    'con una columna de rol nueva' => [
        seccionDeMatriz('| Módulo | ADT | ENC | ORG | AUD | JUR | MC | CAP | COB | PUB |', '| M01 Configuración | V | V | V | V | V | V | V | V | V |'),
        'el encabezado cambió',
    ],
    'con las columnas en otro orden' => [
        seccionDeMatriz('| Módulo | ENC | ADT | ORG | AUD | JUR | MC | CAP | COB |', '| M01 Configuración | V | V | V | V | V | V | V | V |'),
        'el encabezado cambió',
    ],
    'con una fila incompleta' => [
        seccionDeMatriz(ENCABEZADO_SRS, '| M01 Configuración | V,E | V,E | V | — | — | — | — |'),
        'tiene 8 columnas; se esperaban 9',
    ],
    'con una fila sin clave de módulo' => [
        seccionDeMatriz(ENCABEZADO_SRS, '| Configuración | V,E | V,E | V | — | — | — | — | — |'),
        'no empieza con la clave del módulo',
    ],
    'con un módulo repetido' => [
        seccionDeMatriz(ENCABEZADO_SRS, '| M01 Configuración | V | — | — | — | — | — | — | — |', '| M01 Otra | V | — | — | — | — | — | — | — |'),
        'el módulo M01 aparece dos veces',
    ],
    'con una letra fuera de la leyenda' => [
        seccionDeMatriz(ENCABEZADO_SRS, '| M01 Configuración | V,X | V,E | V | — | — | — | — | — |'),
        'la celda «V,X» (módulo M01, columna ADT)',
    ],
    'con una celda vacía en vez de «—»' => [
        seccionDeMatriz(ENCABEZADO_SRS, '| M01 Configuración | V,E |  | V | — | — | — | — | — |'),
        'la celda «» (módulo M01, columna ENC)',
    ],
]);

test('cada habilidad que reciben los roles la exige algún permiso de la tabla', function () {
    $habilidades = collect(Rol::cases())->flatMap(fn (Rol $rol) => $rol->habilidades())->unique()->values()->all();

    expect(MatrizPermisos::habilidadesConocidas())->toContain(...$habilidades);
});

test('cada habilidad de un rol la exige algún permiso que ese mismo rol tiene en la tabla', function (Rol $rol, string $habilidad) {
    $habilidadesDeSusPermisos = collect(Permiso::todos())
        ->filter(fn (Permiso $permiso) => MatrizPermisos::permite($rol, $permiso))
        ->map(fn (Permiso $permiso) => MatrizPermisos::habilidadDeToken($permiso))
        ->all();

    expect($habilidadesDeSusPermisos)->toContain($habilidad);
})->with(fn () => collect(Rol::cases())
    ->flatMap(fn (Rol $rol) => collect($rol->habilidades())
        ->mapWithKeys(fn (string $habilidad) => ["{$rol->value}: {$habilidad}" => [$rol, $habilidad]]))
    ->all());
