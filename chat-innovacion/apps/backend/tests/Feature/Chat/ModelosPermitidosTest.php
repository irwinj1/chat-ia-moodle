<?php

namespace Tests\Feature\Chat;

use App\Models\CtlModeloIa;
use App\Models\MntUsuario;
use App\Services\ModeloIa\ModeloIaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * GET /api/modelos y la autorización por usuario (RF-03).
 */
class ModelosPermitidosTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_usuario_solo_ve_los_modelos_que_tiene_asignados(): void
    {
        $usuario   = MntUsuario::factory()->create();
        $asignado  = CtlModeloIa::factory()->create(['nombre' => 'Asignado']);
        CtlModeloIa::factory()->create(['nombre' => 'Ajeno']);

        $usuario->modelos()->attach($asignado->id, ['otorgado_en' => now()]);

        $this->actingAs($usuario, 'api')
            ->getJson('/api/modelos')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nombre', 'Asignado')
            ->assertJsonPath('total', 1);
    }

    public function test_el_administrador_ve_todos_los_modelos_activos(): void
    {
        $admin = MntUsuario::factory()->admin()->create();
        CtlModeloIa::factory()->count(3)->create();
        CtlModeloIa::factory()->inactivo()->create();

        $this->actingAs($admin, 'api')
            ->getJson('/api/modelos')
            ->assertOk()
            ->assertJsonCount(3, 'data');
    }

    public function test_un_modelo_inactivo_no_aparece_aunque_este_asignado(): void
    {
        $usuario = MntUsuario::factory()->create();
        $modelo  = CtlModeloIa::factory()->inactivo()->create();
        $usuario->modelos()->attach($modelo->id, ['otorgado_en' => now()]);

        $this->actingAs($usuario, 'api')
            ->getJson('/api/modelos')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_el_listado_exige_autenticacion(): void
    {
        $this->getJson('/api/modelos')->assertUnauthorized();
    }

    public function test_no_expone_la_clave_del_proveedor_sin_permiso(): void
    {
        // La clave sí se expone (la usa el selector), pero nunca la API key
        $usuario = MntUsuario::factory()->admin()->create();
        CtlModeloIa::factory()->create(['clave_modelo' => 'openai/gpt-4o']);

        $respuesta = $this->actingAs($usuario, 'api')->getJson('/api/modelos');

        $respuesta->assertJsonPath('data.0.clave_modelo', 'openai/gpt-4o');
        $this->assertStringNotContainsString('api_key', $respuesta->getContent());
    }

    // ── autorizar() ─────────────────────────────────────────────

    public function test_autorizar_rechaza_un_modelo_ajeno_con_403(): void
    {
        $usuario = MntUsuario::factory()->create();
        $modelo  = CtlModeloIa::factory()->create();

        try {
            app(ModeloIaService::class)->autorizar($usuario->id, $modelo->id);
            $this->fail('Se esperaba una ApiException');
        } catch (\App\Exceptions\ApiException $e) {
            $this->assertSame(403, $e->status);
            $this->assertSame('MODELO_NO_AUTORIZADO', $e->codigo);
        }
    }

    public function test_autorizar_rechaza_un_modelo_inactivo_con_422(): void
    {
        $usuario = MntUsuario::factory()->admin()->create();
        $modelo  = CtlModeloIa::factory()->inactivo()->create();

        try {
            app(ModeloIaService::class)->autorizar($usuario->id, $modelo->id);
            $this->fail('Se esperaba una ApiException');
        } catch (\App\Exceptions\ApiException $e) {
            $this->assertSame(422, $e->status);
            $this->assertSame('MODELO_INACTIVO', $e->codigo);
        }
    }

    public function test_autorizar_devuelve_el_modelo_cuando_hay_permiso(): void
    {
        $usuario = MntUsuario::factory()->create();
        $modelo  = CtlModeloIa::factory()->create();
        $usuario->modelos()->attach($modelo->id, ['otorgado_en' => now()]);

        $autorizado = app(ModeloIaService::class)->autorizar($usuario->id, $modelo->id);

        $this->assertTrue($autorizado->is($modelo));
    }

    // ── Sincronización con el proxy ─────────────────────────────

    public function test_sincroniza_los_modelos_nuevos_como_inactivos(): void
    {
        Http::fake(['*/models' => Http::response(['data' => [
            ['id' => 'openai/gpt-4o', 'owned_by' => 'openai', 'context_window' => 128000],
            ['id' => 'anthropic/claude', 'owned_by' => 'anthropic'],
        ]])]);

        $resumen = app(ModeloIaService::class)->sincronizarDesdeProxy();

        $this->assertSame(2, $resumen['nuevos']);
        $this->assertSame(0, $resumen['desactivados']);
        $this->assertSame(2, $resumen['total']);
        $this->assertSame(0, $resumen['activos']);
        $this->assertSame(2, CtlModeloIa::count());
        $this->assertSame(0, CtlModeloIa::where('activo', true)->count());
        $this->assertSame(128000, CtlModeloIa::where('clave_modelo', 'openai/gpt-4o')->value('ventana_contexto'));
    }

    public function test_la_sincronizacion_no_pisa_el_nombre_ni_el_estado_del_administrador(): void
    {
        CtlModeloIa::factory()->create([
            'clave_modelo' => 'openai/gpt-4o',
            'nombre'       => 'GPT-4o (institucional)',
            'activo'       => true,
        ]);

        Http::fake(['*/models' => Http::response(['data' => [['id' => 'openai/gpt-4o']]])]);

        app(ModeloIaService::class)->sincronizarDesdeProxy();

        $modelo = CtlModeloIa::where('clave_modelo', 'openai/gpt-4o')->firstOrFail();
        $this->assertSame('GPT-4o (institucional)', $modelo->nombre);
        $this->assertTrue($modelo->activo);
    }

    public function test_desactiva_los_modelos_que_el_proxy_dejo_de_ofrecer(): void
    {
        CtlModeloIa::factory()->create(['clave_modelo' => 'modelo/retirado', 'activo' => true]);

        Http::fake(['*/models' => Http::response(['data' => [['id' => 'modelo/vigente']]])]);

        $resumen = app(ModeloIaService::class)->sincronizarDesdeProxy();

        $this->assertSame(1, $resumen['desactivados']);
        // No se borra: las conversaciones que lo referencian seguirían siendo válidas
        $this->assertFalse(CtlModeloIa::where('clave_modelo', 'modelo/retirado')->value('activo'));
        $this->assertSame(2, CtlModeloIa::count());
    }

    public function test_el_comando_de_sincronizacion_corre(): void
    {
        Http::fake(['*/models' => Http::response(['data' => [['id' => 'modelo/uno']]])]);

        $this->artisan('modelos:sincronizar')->assertSuccessful();

        $this->assertSame(1, CtlModeloIa::count());
    }
}