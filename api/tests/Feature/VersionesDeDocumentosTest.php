<?php

use App\OpenApi\ApiSpec;
use OpenApi\Attributes as OA;
use PHPUnit\Framework\AssertionFailedError;

/*
 * Las versiones de los documentos no se desfasan del código ni entre sí:
 * - la especificación OpenAPI (ApiSpec, info.version) lleva la versión de docs/API.md;
 * - cada documento de docs/ que dice complementar al SRS ("[`SRS.md`](SRS.md) vX.Y") cita la versión
 *   vigente de docs/SRS.md. Si el SRS sube de versión, esta prueba pide actualizar las citas en el
 *   mismo PR.
 *
 * docs/ está fuera de api/: documentoDeDocs() y rutaEnDocs() (tests/Pest.php) lo encuentran o explican
 * cómo montarlo.
 */

it('declara en OpenAPI la versión de docs/API.md', function () {
    expect(preg_match('/^Versión (\d+)\.(\d+) · /m', documentoDeDocs('API.md'), $version))->toBe(1);

    $info = (new ReflectionClass(ApiSpec::class))->getAttributes(OA\Info::class)[0]->newInstance();

    expect($info->version)->toBe("{$version[1]}.{$version[2]}.0");
});

it('cita la versión vigente del SRS en cada documento que lo complementa', function () {
    expect(preg_match('/Especificación de Requerimientos de Software · Versión (\d+\.\d+)/', documentoDeDocs('SRS.md'), $vigente))->toBe(1);

    $citas = [];
    foreach (glob(dirname(rutaEnDocs('SRS.md')).'/*.md') ?: [] as $ruta) {
        if (preg_match_all('/\[`SRS\.md`\]\(SRS\.md\) v(\d+\.\d+)/', (string) file_get_contents($ruta), $encontradas) > 0) {
            $citas[basename($ruta)] = array_values(array_unique($encontradas[1]));
        }
    }

    expect($citas)->toHaveKeys(['API.md', 'DATABASE.md'])
        ->and($citas)->each->toBe([$vigente[1]]);
});

it('falla con un mensaje que dice cómo montar docs/ si falta un documento', function () {
    expect(fn () => rutaEnDocs('NO-EXISTE.md'))
        ->toThrow(AssertionFailedError::class, 'No encuentro docs/NO-EXISTE.md')
        ->and(fn () => rutaEnDocs('NO-EXISTE.md'))
        ->toThrow(AssertionFailedError::class, 'recréalo con `make up`');
});
