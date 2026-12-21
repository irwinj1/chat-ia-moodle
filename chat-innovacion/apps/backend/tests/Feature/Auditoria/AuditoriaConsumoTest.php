<?php

namespace Tests\Feature\Auditoria;

use App\Models\MntUsuario;
use App\Services\Auditoria\AuditoriaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditoriaConsumoTest extends TestCase
{
    use RefreshDatabase;

    public function test_sanitiza_secretos_en_auditoria_y_aisla_consulta_por_usuario(): void
    {
        $docenteA = MntUsuario::factory()->create();
        $docenteB = MntUsuario::factory()->create();
        $admin = MntUsuario::factory()->create(['rol' => MntUsuario::ROL_ADMIN]);

        /** @var AuditoriaService $auditoria */
        $auditoria = app(AuditoriaService::class);
        $auditoria->registrar($docenteA->id, 'moodle.conexion.creada', 'moodle_conexion', 1, [
            'instance_key' => 'principal',
            'wstoken'      => 'super-secreto-123',
            'nested'       => ['api_key' => 'sk-no-filtrar'],
        ]);
        $auditoria->registrar($docenteB->id, 'workspace.archivo.subido', 'archivo_workspace', 2, ['nombre' => 'a.md']);

        // Docente A solo ve su evento y con secretos redactados
        $resA = $this->actingAs($docenteA, 'api')->getJson('/api/auditoria?alcance=global');
        $resA->assertOk()
            ->assertJsonPath('pagination.total', 1)
            ->assertJsonPath('data.0.metadatos.wstoken', '[REDACTADO]')
            ->assertJsonPath('data.0.metadatos.nested.api_key', '[REDACTADO]');
        $this->assertStringNotContainsString('super-secreto-123', $resA->getContent());
        $this->assertStringNotContainsString('sk-no-filtrar', $resA->getContent());

        // Admin con alcance global ve ambos
        $this->actingAs($admin, 'api')
            ->getJson('/api/auditoria?alcance=global')
            ->assertOk()
            ->assertJsonPath('pagination.total', 2);

        // Consumo propio
        $this->actingAs($docenteA, 'api')
            ->getJson('/api/consumo/mio')
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'tokens_hoy',
                    'limite_diario_tokens',
                    'tokens_prompt_total',
                    'tokens_respuesta_total',
                    'ejecuciones_agente_total',
                    'ejecuciones_agente_hoy',
                ],
            ]);
    }
}
