<?php

use App\Enums\Rol;
use App\Models\Mesa;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DevelopmentSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Corre un seeder como en desarrollo (APP_ENV=local, SEED_PRINT_CREDENTIALS=true) y devuelve las
 * credenciales que imprimió en consola, por usuario.
 *
 * @return array<string, array{rol: string, mesa: string, pin: string, token: string}>
 */
function sembrarComoEnDesarrollo(string $seeder): array
{
    app()->detectEnvironment(fn () => 'local');
    config(['seeding.print_credentials' => true]);

    Artisan::call('db:seed', ['--class' => $seeder, '--force' => true]);

    $credenciales = [];
    foreach (explode("\n", Artisan::output()) as $linea) {
        // | usuario | rol | mesa | PIN | token (id|texto) |
        if (preg_match('/^\|\s*(\S+)\s*\|\s*(\S+)\s*\|\s*(.+?)\s*\|\s*(\d{6})\s*\|\s*(\d+\|\S+)\s*\|$/', trim($linea), $m)) {
            $credenciales[$m[1]] = ['rol' => $m[2], 'mesa' => $m[3], 'pin' => $m[4], 'token' => $m[5]];
        }
    }

    return $credenciales;
}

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

it('crea un usuario por cada rol y tres capturadores, uno por mesa', function () {
    sembrarComoEnDesarrollo(DevelopmentSeeder::class);

    $porRol = User::query()->get()->countBy(fn (User $user) => $user->role->value)->sortKeys()->all();
    $mesasDeCapturadores = User::query()->where('role', Rol::Capturador)->pluck('mesa_id')->sort()->values()->all();
    $otrosConMesa = User::query()->where('role', '<>', Rol::Capturador)->whereNotNull('mesa_id')->count();

    expect($porRol)->toBe([
        'administrador_tecnico' => 1, 'auditor' => 1, 'capturador' => 3, 'cobrador' => 1,
        'encargado_evento' => 1, 'jurado' => 1, 'maestro_ceremonia' => 1, 'organizador' => 1,
    ])
        ->and($mesasDeCapturadores)->toBe(Mesa::query()->orderBy('id')->pluck('id')->all())
        ->and($otrosConMesa)->toBe(0);
});

it('da a cada usuario un nombre para mostrar, distinto del de los demás', function () {
    sembrarComoEnDesarrollo(DevelopmentSeeder::class);

    $nombres = User::query()->pluck('nombre');

    expect($nombres->filter(fn (string $nombre) => trim($nombre) !== ''))->toHaveCount(10)
        ->and($nombres->unique())->toHaveCount(10);
});

it('imprime para cada usuario un PIN de 6 dígitos válido y un token swagger-dev que lo autentica', function () {
    $credenciales = sembrarComoEnDesarrollo(DevelopmentSeeder::class);

    expect($credenciales)->toHaveCount(10);

    foreach ($credenciales as $username => $credencial) {
        $user = User::query()->where('username', $username)->sole();
        $token = PersonalAccessToken::findToken($credencial['token']);

        expect(Hash::check($credencial['pin'], $user->password))->toBeTrue()
            ->and($token?->tokenable_id)->toBe($user->id)
            ->and($token?->name)->toBe('swagger-dev')
            ->and($token?->abilities)->toBe($user->role->habilidades());
    }
});

it('genera PIN nuevos en cada corrida y deja un solo token swagger-dev por usuario', function () {
    $primera = sembrarComoEnDesarrollo(DevelopmentSeeder::class);

    $segunda = sembrarComoEnDesarrollo(DevelopmentSeeder::class);

    expect(array_column($segunda, 'pin'))->not->toBe(array_column($primera, 'pin'))
        ->and(User::query()->count())->toBe(10)
        ->and(PersonalAccessToken::query()->where('name', 'swagger-dev')->count())->toBe(10);
});

it('DatabaseSeeder imprime las credenciales en desarrollo (make fresh)', function () {
    $credenciales = sembrarComoEnDesarrollo(DatabaseSeeder::class);

    expect($credenciales)->toHaveCount(10);
});
