<?php

use App\Enums\EstadoPareja;
use App\Enums\OrigenCategoria;
use App\Enums\OrigenRegistro;
use App\Models\Integrante;
use App\Models\Pareja;
use App\Models\Tarjeta;
use App\Models\User;
use Database\Seeders\CatalogoSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DevelopmentSeeder;
use Database\Seeders\ParejasDemoSeeder;
use Illuminate\Support\Facades\Artisan;

/*
 * Datos de demostración (docs/API.md §7): ficticios, solo en local y solo si se piden.
 */

beforeEach(function () {
    app()->detectEnvironment(fn () => 'local');
    config(['seeding.print_credentials' => true]);
});

it('crea 50 parejas repartidas entre mesas, estilos, categorías y orígenes, con bajas', function () {
    $this->seed([DevelopmentSeeder::class, ParejasDemoSeeder::class]);

    $parejas = Pareja::query()->with(['mesa', 'estilo', 'categoria', 'categoriaCalculada', 'tarjeta', 'integrantes'])->get();

    expect($parejas)->toHaveCount(ParejasDemoSeeder::TOTAL)
        ->and($parejas->countBy('mesa.nombre')->sortKeys()->all())->toBe(['Mesa Adulto' => 16, 'Mesa Infantil' => 17, 'Mesa Juvenil' => 17])
        ->and($parejas->pluck('estilo.clave')->unique())->toHaveCount(6)
        ->and($parejas->pluck('categoria.clave')->unique()->sort()->values()->all())->toBe(['adulto', 'infantil', 'juvenil'])
        ->and($parejas->countBy('categoria_origen.value')->keys()->sort()->values()->all())->toBe([OrigenCategoria::Capturador->value, OrigenCategoria::Sistema->value])
        ->and($parejas->countBy('origen_registro.value')->keys()->sort()->values()->all())->toBe([OrigenRegistro::Mesa->value, OrigenRegistro::Preregistro->value])
        ->and($parejas->where('estado', EstadoPareja::Inactiva))->toHaveCount(3)
        ->and($parejas->pluck('folio')->unique())->toHaveCount(ParejasDemoSeeder::TOTAL)
        ->and(Integrante::query()->count())->toBe(2 * ParejasDemoSeeder::TOTAL);

    foreach ($parejas as $pareja) {
        expect($pareja->integrantes->pluck('posicion')->all())->toBe([1, 2])
            ->and($pareja->telefono ?? '000 000 0000')->toMatch('/\A000 \d{3} \d{4}\z/')
            ->and($pareja->tarjeta?->mesa_id)->toBe($pareja->mesa_id)
            // El capturador solo sube la categoría (RF-INS-08).
            ->and($pareja->categoria?->orden)->toBeGreaterThanOrEqual($pareja->categoriaCalculada?->orden);
    }
});

it('usa las tarjetas del final de cada mesa y deja libres las primeras 200', function () {
    $this->seed([DevelopmentSeeder::class, ParejasDemoSeeder::class]);

    $usadas = Tarjeta::query()->whereHas('parejas')->orderBy('numero')->pluck('numero');

    foreach ([[1, 200], [251, 450], [501, 700], [751, 800]] as [$desde, $hasta]) {
        expect($usadas->filter(fn (int $numero) => $numero >= $desde && $numero <= $hasta))->toBeEmpty();
    }
});

it('no repite las parejas al correr otra vez, aunque DevelopmentSeeder cambie los PIN', function () {
    $this->seed([DevelopmentSeeder::class, ParejasDemoSeeder::class]);
    $folios = Pareja::query()->orderBy('folio')->pluck('folio')->all();

    $this->seed([DevelopmentSeeder::class, ParejasDemoSeeder::class]);

    expect(Pareja::query()->orderBy('folio')->pluck('folio')->all())->toBe($folios);
});

it('se niega fuera de local', function () {
    $this->seed(DevelopmentSeeder::class);
    app()->detectEnvironment(fn () => 'production');

    // --force, como make seed: sin él, db:seed ya se niega en producción.
    expect(fn () => Artisan::call('db:seed', ['--class' => ParejasDemoSeeder::class, '--force' => true]))
        ->toThrow(RuntimeException::class, 'APP_ENV=local')
        ->and(Pareja::query()->count())->toBe(0);
});

it('pide los usuarios de desarrollo si faltan, sin crear nada', function () {
    $this->seed(CatalogoSeeder::class);

    expect(fn () => $this->seed(ParejasDemoSeeder::class))->toThrow(RuntimeException::class, 'make seed SEEDER=DevelopmentSeeder')
        ->and(Pareja::query()->count())->toBe(0)
        ->and(User::query()->count())->toBe(0);
});

it('no se crean con make fresh ni con DevelopmentSeeder: las pruebas manuales cuentan con tarjetas libres', function (string $seeder) {
    $this->seed($seeder);

    expect(Pareja::query()->count())->toBe(0);
})->with([DatabaseSeeder::class, DevelopmentSeeder::class]);
