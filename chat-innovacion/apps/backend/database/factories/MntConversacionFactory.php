<?php

namespace Database\Factories;

use App\Models\CtlAgente;
use App\Models\CtlModeloIa;
use App\Models\MntConversacion;
use App\Models\MntUsuario;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MntConversacion>
 */
class MntConversacionFactory extends Factory
{
    protected $model = MntConversacion::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'usuario_id' => MntUsuario::factory(),
            'agente_id'  => CtlAgente::factory(),
            'modelo_id'  => CtlModeloIa::factory(),
            'titulo'     => fake()->sentence(4),
            'archivada'  => false,
        ];
    }
}
