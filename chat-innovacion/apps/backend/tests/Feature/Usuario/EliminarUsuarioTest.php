<?php

namespace Tests\Feature\Usuario;

use App\Exceptions\ReglaNegocioException;
use App\Models\MntUsuario;
use App\Services\Usuario\UsuarioService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * DELETE /api/usuarios/{id}
 */
class EliminarUsuarioTest extends TestCase
{
    use RefreshDatabase;

    public function test_elimina_otro_usuario(): void
    {
        $autenticado = MntUsuario::factory()->admin()->create();
        $otro = MntUsuario::factory()->create();

        $this->actingAs($autenticado, 'api')
            ->deleteJson("/api/usuarios/{$otro->id}")
            ->assertOk()
            ->assertJson(['message' => 'Usuario eliminado correctamente.']);

        $this->assertDatabaseMissing('mnt_usuario', ['id' => $otro->id]);
    }

    public function test_responde_404_si_no_existe(): void
    {
        $autenticado = MntUsuario::factory()->admin()->create();

        $this->actingAs($autenticado, 'api')
            ->deleteJson('/api/usuarios/999999')
            ->assertStatus(404)
            ->assertJson(['codigo' => 'NO_ENCONTRADO']);
    }

    public function test_responde_422_al_eliminarse_a_si_mismo(): void
    {
        $autenticado = MntUsuario::factory()->admin()->create();

        $this->actingAs($autenticado, 'api')
            ->deleteJson("/api/usuarios/{$autenticado->id}")
            ->assertStatus(422)
            ->assertJson([
                'status'  => 422,
                'codigo'  => 'USUARIO_PROPIO_NO_ELIMINABLE',
                'message' => 'No puedes eliminar tu propio usuario',
            ]);

        $this->assertDatabaseHas('mnt_usuario', ['id' => $autenticado->id]);
    }

    public function test_la_regla_se_cumple_sin_sesion_como_en_un_job(): void
    {
        $usuario = MntUsuario::factory()->create();

        try {
            app(UsuarioService::class)->eliminar($usuario->id, $usuario->id);
            $this->fail('Debió lanzar ReglaNegocioException');
        } catch (ReglaNegocioException $e) {
            $this->assertSame('USUARIO_PROPIO_NO_ELIMINABLE', $e->codigo);
        }

        $this->assertDatabaseHas('mnt_usuario', ['id' => $usuario->id]);
    }
}
