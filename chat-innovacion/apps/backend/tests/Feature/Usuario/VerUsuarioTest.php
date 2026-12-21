<?php

namespace Tests\Feature\Usuario;

use App\Models\MntUsuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * GET /api/usuarios/{id}
 */
class VerUsuarioTest extends TestCase
{
    use RefreshDatabase;

    public function test_devuelve_el_usuario(): void
    {
        $autenticado = MntUsuario::factory()->admin()->create();
        $usuario = MntUsuario::factory()->create(['nombre' => 'Ana García', 'email' => 'ana@example.com']);

        $this->actingAs($autenticado, 'api')
            ->getJson("/api/usuarios/{$usuario->id}")
            ->assertOk()
            ->assertExactJson([
                'data' => [
                    'id'     => $usuario->id,
                    'nombre' => 'Ana García',
                    'email'  => 'ana@example.com',
                    'rol'    => MntUsuario::ROL_USUARIO,
                    'activo' => true,
                ],
            ]);
    }

    public function test_responde_404_si_no_existe(): void
    {
        $autenticado = MntUsuario::factory()->admin()->create();

        $this->actingAs($autenticado, 'api')
            ->getJson('/api/usuarios/999999')
            ->assertStatus(404)
            ->assertJson(['status' => 404, 'codigo' => 'NO_ENCONTRADO']);
    }
}
