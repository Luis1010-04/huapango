<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

it('responde 200 en la ruta de salud /up', function () {
    $this->get('/up')->assertOk();
});

it('corre contra PostgreSQL 17 real, en la base de pruebas', function () {
    $connection = DB::connection();

    expect($connection->getDriverName())->toBe('pgsql')
        ->and($connection->getDatabaseName())->toBe('huapango_test')
        ->and(DB::scalar('select version()'))->toStartWith('PostgreSQL 17');
});

it('aplica las migraciones base', function () {
    expect(Schema::hasTable('users'))->toBeTrue()
        ->and(Schema::hasTable('cache'))->toBeTrue()
        ->and(Schema::hasTable('personal_access_tokens'))->toBeTrue();
});

it('trabaja en UTC y muestra en America/Mexico_City', function () {
    expect(config('app.timezone'))->toBe('UTC')
        ->and(date_default_timezone_get())->toBe('UTC')
        ->and(DB::scalar('show timezone'))->toBe('UTC')
        ->and(config('app.display_timezone'))->toBe('America/Mexico_City');
});

it('responde errores del API en application/problem+json bajo /api/v1', function () {
    $this->get('/api/v1/ruta-inexistente')
        ->assertNotFound()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJson(['status' => 404, 'codigo' => 'no_encontrado']);
});
