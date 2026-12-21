<?php

namespace Database\Factories;

use App\Models\MntUsuario;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MntUsuario>
 */
class MntUsuarioFactory extends Factory
{
    protected $model = MntUsuario::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nombre'   => fake()->name(),
            'email'    => fake()->unique()->safeEmail(),
            'password' => 'password', // el cast 'hashed' del modelo la cifra
            // Explícitos aunque la tabla tenga valor por defecto: así el modelo
            // recién creado ya los trae en memoria, sin un refresh desde la BD
            'rol'             => MntUsuario::ROL_USUARIO,
            'activo'          => true,
            'estado_registro' => MntUsuario::ESTADO_APROBADO,
        ];
    }

    public function admin(): static
    {
        return $this->state(fn () => [
            'rol'             => MntUsuario::ROL_ADMIN,
            'activo'          => true,
            'estado_registro' => MntUsuario::ESTADO_APROBADO,
        ]);
    }

    public function pendiente(): static
    {
        return $this->state(fn () => [
            'rol'             => MntUsuario::ROL_USUARIO,
            'activo'          => false,
            'estado_registro' => MntUsuario::ESTADO_PENDIENTE,
        ]);
    }

    public function rechazado(?string $motivo = null): static
    {
        return $this->state(fn () => [
            'rol'             => MntUsuario::ROL_USUARIO,
            'activo'          => false,
            'estado_registro' => MntUsuario::ESTADO_RECHAZADO,
            'motivo_rechazo'  => $motivo,
        ]);
    }

    public function inactivo(): static
    {
        return $this->state(fn () => ['activo' => false]);
    }
}
