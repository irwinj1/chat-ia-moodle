<?php

namespace Tests\Feature\Chat;

use App\Models\CtlAgente;
use App\Models\MntUsuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AgentePublicacionApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_solo_admin_puede_activar_un_agente_importado(): void
    {
        $admin = MntUsuario::factory()->admin()->create();
        $agente = CtlAgente::factory()->create(['activo' => false]);

        $this->actingAs($admin, 'api')
            ->patchJson("/api/agentes/{$agente->id}/estado", ['activo' => true])
            ->assertOk()
            ->assertJsonPath('data.activo', true);

        $this->assertDatabaseHas('ctl_agente', ['id' => $agente->id, 'activo' => true]);
    }

    public function test_usuario_normal_no_puede_publicar_un_agente(): void
    {
        $usuario = MntUsuario::factory()->create();
        $agente = CtlAgente::factory()->create(['activo' => false]);

        $this->actingAs($usuario, 'api')
            ->patchJson("/api/agentes/{$agente->id}/estado", ['activo' => true])
            ->assertForbidden();

        $this->assertDatabaseHas('ctl_agente', ['id' => $agente->id, 'activo' => false]);
    }
}
