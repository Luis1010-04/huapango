<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Concurso;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Concurso>
 */
class ConcursoFactory extends Factory
{
    private static int $siguiente = 0;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $numero = ++self::$siguiente;

        return [
            'clave' => sprintf('T%04d', $numero),
            'nombre' => "Concurso de prueba {$numero}",
            'edicion' => 'XLII',
            'fecha_inicio' => '2027-02-05',
            'fecha_fin' => '2027-02-06',
            'fecha_corte_edad' => '2027-02-05',
            'cuota_inscripcion' => '300.00',
            'diferencia_edad_maxima' => 4,
            'total_tarjetas' => 800,
            'activo' => true,
        ];
    }
}
