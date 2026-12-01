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
        ->and(Concurso::query()->where('clave', 'NF27')->value('total_tarjetas'))->toBe(800);
});

it('es idempotente: correrlo dos veces no duplica nada', function () {
    $this->seed(CatalogoSeeder::class);

    $this->seed(CatalogoSeeder::class);

    expect([
        Concurso::query()->count(), Estilo::query()->count(), Categoria::query()->count(),
        Mesa::query()->count(), Tarjeta::query()->count(),
    ])->toBe([1, 6, 3, 3, 800]);
});

it('DatabaseSeeder siembra el catálogo y no crea usuarios fuera de desarrollo', function () {
    $this->seed(DatabaseSeeder::class);

    expect(Tarjeta::query()->count())->toBe(800)
        ->and(User::query()->count())->toBe(0);
});
