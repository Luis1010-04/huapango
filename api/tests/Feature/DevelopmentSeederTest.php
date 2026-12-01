<?php

use Database\Seeders\DevelopmentSeeder;

it('se niega a ejecutarse si APP_ENV no es local', function () {
    config(['seeding.print_credentials' => true]);

    expect(fn () => $this->seed(DevelopmentSeeder::class))
        ->toThrow(RuntimeException::class, 'APP_ENV=local');
});

it('se niega a ejecutarse si SEED_PRINT_CREDENTIALS no es true', function () {
    $this->app->detectEnvironment(fn () => 'local');
    config(['seeding.print_credentials' => false]);

    expect(fn () => $this->seed(DevelopmentSeeder::class))
        ->toThrow(RuntimeException::class, 'SEED_PRINT_CREDENTIALS=true');
});

it('se ejecuta con APP_ENV=local y SEED_PRINT_CREDENTIALS=true', function () {
    $this->app->detectEnvironment(fn () => 'local');
    config(['seeding.print_credentials' => true]);

    $this->seed(DevelopmentSeeder::class);

    expect(true)->toBeTrue();
});
