<?php

use App\Models\Pareja;
use App\Providers\AppServiceProvider;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\LazyLoadingViolationException;

/*
 * Fuera de producción, leer una relación que no se cargó lanza una excepción: una consulta por fila (N+1)
 * hace fallar las pruebas en vez de pasar en silencio. En producción no se bloquea: ese descuido solo
 * haría más lenta la respuesta, y no debe tirar el evento.
 */

afterEach(function () {
    Model::preventLazyLoading();
});

it('lanza una excepción al leer fila por fila una relación que no se cargó', function () {
    Pareja::factory()->count(2)->create();

    expect(fn () => Pareja::query()->get()->map(fn (Pareja $pareja) => $pareja->estilo))
        ->toThrow(LazyLoadingViolationException::class);
});

it('no bloquea la lectura en producción', function () {
    $this->app->detectEnvironment(fn () => 'production');

    (new AppServiceProvider($this->app))->boot();

    expect(Model::preventsLazyLoading())->toBeFalse();
});
