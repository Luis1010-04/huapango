<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Categoria;
use App\Models\Concurso;
use App\Models\Mesa;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Por defecto, rangos de tarjetas que nunca se traslapan entre sí ([n*1000+1, n*1000+250]).
 * La categoría se crea en el mismo concurso de la mesa.
 *
 * @extends Factory<Mesa>
 */
class MesaFactory extends Factory
{
    private static int $siguiente = 0;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $numero = ++self::$siguiente;

        return [
            'concurso_id' => Concurso::factory(),
            'categoria_id' => fn (array $atributos) => Categoria::factory()->create(['concurso_id' => $atributos['concurso_id']])->id,
            'nombre' => "Mesa {$numero}",
            'tarjeta_desde' => $numero * 1000 + 1,
            'tarjeta_hasta' => $numero * 1000 + 250,
            'activo' => true,
        ];
    }
}
