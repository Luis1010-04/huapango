<?php

use App\Models\Categoria;
use App\Models\Concurso;
use App\Models\Estilo;
use App\Models\Mesa;
use App\Models\Tarjeta;
use App\Models\User;
use Database\Seeders\CatalogoSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\DB;

it('siembra el concurso NF27 con sus 6 estilos en el orden de la convocatoria', function () {
    $this->seed(CatalogoSeeder::class);

    $concurso = Concurso::query()->where('clave', 'NF27')->sole();

    expect($concurso->estilos()->orderBy('orden')->pluck('nombre')->all())
        ->toBe(['Tamaulipeco', 'Veracruzano', 'Queretano', 'Hidalguense', 'Potosino', 'Poblano']);
});

it('siembra Infantil 6–12, Juvenil 13–17 y Adulto 18+ con una mesa y su rango de tarjetas cada una', function () {
    $this->seed(CatalogoSeeder::class);

    $mesas = Mesa::query()->with('categoria')->orderBy('tarjeta_desde')->get()
        ->map(fn (Mesa $mesa) => [
            $mesa->categoria?->nombre, $mesa->categoria?->edad_min, $mesa->categoria?->edad_max,
            $mesa->nombre, $mesa->tarjeta_desde, $mesa->tarjeta_hasta,
        ])
        ->all();

    expect($mesas)->toBe([
        ['Infantil', 6, 12, 'Mesa Infantil', 1, 250],
        ['Juvenil', 13, 17, 'Mesa Juvenil', 251, 500],
        ['Adulto', 18, null, 'Mesa Adulto', 501, 750],
    ]);
});

it('crea las tarjetas 1 a 800: cada una en el rango de su mesa y la reserva 751–800 sin mesa', function () {
    $this->seed(CatalogoSeeder::class);

    $numeros = Tarjeta::query()->orderBy('numero')->pluck('numero')->all();
    $fueraDeRango = DB::table('tarjetas')
        ->join('mesas', 'mesas.id', '=', 'tarjetas.mesa_id')
        ->where(fn ($consulta) => $consulta
            ->whereColumn('tarjetas.numero', '<', 'mesas.tarjeta_desde')
            ->orWhereColumn('tarjetas.numero', '>', 'mesas.tarjeta_hasta'))
        ->count();
    $reserva = Tarjeta::query()->whereNull('mesa_id')->orderBy('numero')->pluck('numero')->all();

    expect($numeros)->toBe(range(1, 800))
        ->and($fueraDeRango)->toBe(0)
        ->and($reserva)->toBe(range(751, 800))
        ->and(Concurso::query()->where('clave', 'NF27')->sole()->only('total_tarjetas', 'reserva_desde', 'reserva_hasta'))
        ->toBe(['total_tarjetas' => 800, 'reserva_desde' => 751, 'reserva_hasta' => 800]);
});

it('cubre las edades sin huecos: cada edad cae en una sola categoría', function (int $edad, ?string $categoria) {
    $this->seed(CatalogoSeeder::class);

    $categorias = Categoria::query()
        ->whereRaw("int4range(edad_min, edad_max, '[]') @> ?::integer", [$edad])
        ->pluck('clave')
        ->all();

    expect($categorias)->toBe($categoria === null ? [] : [$categoria]);
})->with([
    '5 (sin categoría)' => [5, null],
    '6' => [6, 'infantil'],
    '12' => [12, 'infantil'],
    '13' => [13, 'juvenil'],
    '17' => [17, 'juvenil'],
    '18' => [18, 'adulto'],
    '120' => [120, 'adulto'],
]);

it('reparte los números de los bordes en la mesa o reserva que les toca', function (int $numero, ?string $mesa) {
    $this->seed(CatalogoSeeder::class);

    $tarjeta = Tarjeta::query()->with('mesa')->where('numero', $numero)->sole();

    expect($tarjeta->mesa?->nombre)->toBe($mesa);
})->with([
    '250' => [250, 'Mesa Infantil'],
    '251' => [251, 'Mesa Juvenil'],
    '500' => [500, 'Mesa Juvenil'],
    '501' => [501, 'Mesa Adulto'],
    '750' => [750, 'Mesa Adulto'],
    '751 (reserva)' => [751, null],
    '800 (reserva)' => [800, null],
]);

it('no crea números después del 800', function () {
    $this->seed(CatalogoSeeder::class);

    expect(Tarjeta::query()->where('numero', 801)->exists())->toBeFalse();
});

it('es idempotente: correrlo dos veces no duplica nada ni avisa de inconsistencias', function () {
    $this->seed(CatalogoSeeder::class);

    $this->artisan('db:seed', ['--class' => CatalogoSeeder::class])
        ->doesntExpectOutputToContain('no coinciden')
        ->assertSuccessful();

    expect([
        Concurso::query()->count(), Estilo::query()->count(), Categoria::query()->count(),
        Mesa::query()->count(), Tarjeta::query()->count(),
    ])->toBe([1, 6, 3, 3, 800]);
});

it('no revierte la configuración hecha en la base al correrlo otra vez', function () {
    $this->seed(CatalogoSeeder::class);
    $concurso = Concurso::query()->where('clave', 'NF27')->sole();
    $concurso->update(['cuota_inscripcion' => '350.00', 'fecha_corte_edad' => '2027-02-06']);
    $concurso->estilos()->where('clave', 'poblano')->update(['activo' => false]);
    $concurso->categorias()->where('clave', 'adulto')->update(['edad_max' => 99]);
    $concurso->mesas()->where('nombre', 'Mesa Juvenil')->update(['tarjeta_hasta' => 480]);

    $this->seed(CatalogoSeeder::class);

    $concurso->refresh();
    expect($concurso->cuota_inscripcion)->toBe('350.00')
        ->and($concurso->fecha_corte_edad?->toDateString())->toBe('2027-02-06')
        ->and($concurso->estilos()->where('clave', 'poblano')->value('activo'))->toBeFalse()
        ->and($concurso->categorias()->where('clave', 'adulto')->value('edad_max'))->toBe(99)
        ->and($concurso->mesas()->where('nombre', 'Mesa Juvenil')->value('tarjeta_hasta'))->toBe(480);
});

it('avisa sin corregir de las tarjetas que ya no coinciden con el rango de su mesa', function () {
    $this->seed(CatalogoSeeder::class);
    $juvenil = Mesa::query()->where('nombre', 'Mesa Juvenil')->sole();
    $juvenil->update(['tarjeta_hasta' => 480]);

    $this->artisan('db:seed', ['--class' => CatalogoSeeder::class])
        ->expectsOutputToContain('20 tarjetas de NF27 no coinciden con el rango de su mesa (481, 482, 483, 484, 485, 486, 487, 488, 489, 490, …)')
        ->assertSuccessful();

    expect(Tarjeta::query()->whereBetween('numero', [481, 500])->pluck('mesa_id')->unique()->all())->toBe([$juvenil->id])
        ->and(Tarjeta::query()->count())->toBe(800);
});

it('crea las tarjetas que falten según los rangos guardados en la base', function () {
    $this->seed(CatalogoSeeder::class);
    $adulto = Categoria::query()->where('clave', 'adulto')->sole();
    $extra = Mesa::factory()->create([
        'concurso_id' => $adulto->concurso_id,
        'categoria_id' => $adulto->id,
        'tarjeta_desde' => 801,
        'tarjeta_hasta' => 850,
    ]);

    $this->artisan('db:seed', ['--class' => CatalogoSeeder::class])
        ->doesntExpectOutputToContain('no coinciden')
        ->assertSuccessful();

    expect(Tarjeta::query()->where('mesa_id', $extra->id)->orderBy('numero')->pluck('numero')->all())->toBe(range(801, 850))
        ->and(Tarjeta::query()->count())->toBe(850);
});

it('DatabaseSeeder siembra el catálogo y no crea usuarios fuera de desarrollo', function () {
    $this->seed(DatabaseSeeder::class);

    expect(Tarjeta::query()->count())->toBe(800)
        ->and(User::query()->count())->toBe(0);
});
