<?php

namespace Database\Factories;

use App\Models\CtlAgente;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CtlAgente>
 */
class CtlAgenteFactory extends Factory
{
    protected $model = CtlAgente::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nombre'         => fake()->words(2, true),
            'descripcion'    => fake()->sentence(),
            'prompt_sistema' => fake()->paragraph(),
            'modelo_id'      => null,
            'temperatura'    => 0.70,
            'max_tokens'     => null,
            'herramientas'   => null,
            'activo'         => true,
        ];
    }

    public function inactivo(): static
    {
        return $this->state(fn () => ['activo' => false]);
    }
}
