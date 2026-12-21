<?php

namespace Database\Factories;

use App\Models\CtlModeloIa;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CtlModeloIa>
 */
class CtlModeloIaFactory extends Factory
{
    protected $model = CtlModeloIa::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $clave = fake()->unique()->slug(3);

        return [
            'nombre'           => fake()->words(2, true),
            'clave_modelo'     => $clave,
            'descripcion'      => fake()->sentence(),
            'ventana_contexto' => fake()->randomElement([8192, 32768, 128000]),
            'activo'           => true,
        ];
    }

    public function inactivo(): static
    {
        return $this->state(fn () => ['activo' => false]);
    }
}
