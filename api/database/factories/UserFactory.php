<?php

namespace Database\Factories;

use App\Enums\EstadoUsuario;
use App\Enums\Rol;
use App\Models\Mesa;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * Hash del PIN de prueba (solo pruebas; los usuarios de desarrollo usan PIN aleatorio).
     */
    protected static ?string $pin = null;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'username' => Str::lower(fake()->unique()->userName()),
            'nombre' => fake()->name(),
            'password' => static::$pin ??= Hash::make('000000'),
            'role' => Rol::Auditor,
            'mesa_id' => null,
            'estado' => EstadoUsuario::Activo,
        ];
    }

    /**
     * Cualquier rol que no requiere mesa.
     */
    public function conRol(Rol $rol): static
    {
        return $this->state(fn () => ['role' => $rol, 'mesa_id' => null]);
    }

    /**
     * Usuario dado de baja: no puede entrar.
     */
    public function inactivo(): static
    {
        return $this->state(fn () => ['estado' => EstadoUsuario::Inactivo]);
    }

    /**
     * Capturador con su mesa (si no se indica, se crea una).
     */
    public function capturador(?Mesa $mesa = null): static
    {
        return $this->state(fn () => [
            'role' => Rol::Capturador,
            'mesa_id' => $mesa !== null ? $mesa->id : Mesa::factory(),
        ]);
    }
}
