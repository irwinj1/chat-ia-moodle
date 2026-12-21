<?php

namespace Database\Factories;

use App\Models\MntConversacion;
use App\Models\MntMensaje;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MntMensaje>
 */
class MntMensajeFactory extends Factory
{
    protected $model = MntMensaje::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'conversacion_id' => MntConversacion::factory(),
            'rol'             => MntMensaje::ROL_USUARIO,
            'contenido'       => fake()->paragraph(),
            'estado'          => MntMensaje::ESTADO_COMPLETO,
        ];
    }

    public function delAsistente(): static
    {
        return $this->state(fn () => [
            'rol'              => MntMensaje::ROL_ASISTENTE,
            'tokens_prompt'    => fake()->numberBetween(10, 500),
            'tokens_respuesta' => fake()->numberBetween(10, 800),
        ]);
    }
}
