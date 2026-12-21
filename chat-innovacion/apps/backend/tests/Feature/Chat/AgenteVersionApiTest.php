<?php

namespace Tests\Feature\Chat;

use App\Models\CtlAgente;
use App\Models\MntUsuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AgenteVersionApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrador_publica_y_lista_versiones_del_agente(): void
    {
        $admin = MntUsuario::factory()->admin()->create();
        $agente = CtlAgente::factory()->create([
            'nombre' => 'Tutor',
            'descripcion' => 'Tutor general',
            'prompt_sistema' => 'prompt base',
        ]);

        $this->actingAs($admin, 'api')
            ->postJson("/api/agentes/{$agente->id}/versiones", [
                'prompt_sistema' => 'prompt revisado',
                'herramientas' => ['moodle_get_courses'],
                'archivos' => ['guia.md'],
            ])
            ->assertCreated()
            ->assertJsonPath('data.version', 1)
            ->assertJsonPath('data.prompt_sistema', 'prompt revisado')
            ->assertJsonPath('data.creado_por', $admin->id);

        $this->actingAs($admin, 'api')
            ->getJson("/api/agentes/{$agente->id}/versiones")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.version', 1);
    }

    public function test_usuario_normal_no_puede_publicar_versiones_de_agentes(): void
    {
        $usuario = MntUsuario::factory()->create();
        $agente = CtlAgente::factory()->create();

        $this->actingAs($usuario, 'api')
            ->postJson("/api/agentes/{$agente->id}/versiones", [
                'prompt_sistema' => 'no permitido',
            ])
            ->assertForbidden();
    }
}
