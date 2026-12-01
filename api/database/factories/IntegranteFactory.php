<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Integrante;
use App\Models\Pareja;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Integrante en el concurso de su pareja.
 *
 * @extends Factory<Integrante>
 */
class IntegranteFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'pareja_id' => Pareja::factory(),
            'concurso_id' => fn (array $atributos) => Pareja::query()->whereKey($atributos['pareja_id'])->value('concurso_id'),
            'posicion' => 1,
            'nombres' => fake()->firstName(),
            'apellido_paterno' => fake()->lastName(),
            'apellido_materno' => fake()->lastName(),
            'edad' => 20,
            'categoria_edad_id' => null,
        ];
    }
}
