<?php

namespace Tests\Feature\Chat;

use App\Models\CtlModeloIa;
use App\Models\MntUsuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Administración del catálogo de modelos.
 *
 * Existe por un defecto real: los modelos nacen inactivos y GET /api/modelos
 * filtra por activo, así que sin una forma de habilitarlos el selector del
 * chat se ve vacío para siempre, incluso después de sincronizar.
 */
class AdministracionModelosTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): MntUsuario
    {
        return MntUsuario::factory()->admin()->create();
    }

    // ── El defecto reproducido ──────────────────────────────────

    public function test_sincronizar_sin_activar_deja_el_selector_vacio(): void
    {
        Http::fake(['*/models' => Http::response(['data' => [['id' => 'openai/gpt-4o']]])]);
        $admin = $this->admin();

        $this->artisan('modelos:sincronizar')->assertSuccessful();

        // El modelo existe pero no se puede elegir: este era el síntoma
        $this->assertSame(1, CtlModeloIa::count());
        $this->actingAs($admin, 'api')->getJson('/api/modelos')->assertJsonCount(0, 'data');
    }

    public function test_sincronizar_con_activar_llena_el_selector(): void
    {
        Http::fake(['*/models' => Http::response(['data' => [
            ['id' => 'openai/gpt-4o'],
            ['id' => 'anthropic/claude'],
        ]])]);
        $admin = $this->admin();

        $this->artisan('modelos:sincronizar --activar')->assertSuccessful();

        $this->actingAs($admin, 'api')->getJson('/api/modelos')->assertJsonCount(2, 'data');
    }

    public function test_el_resumen_informa_cuantos_quedan_activos(): void
    {
        Http::fake(['*/models' => Http::response(['data' => [['id' => 'm1'], ['id' => 'm2']]])]);

        $resumen = app(\App\Services\ModeloIa\ModeloIaService::class)->sincronizarDesdeProxy(true);

        $this->assertSame(2, $resumen['activos']);
        $this->assertSame(2, $resumen['nuevos']);
    }

    // ── Catálogo y habilitación ─────────────────────────────────

    public function test_el_catalogo_muestra_tambien_los_inactivos(): void
    {
        CtlModeloIa::factory()->create(['nombre' => 'Activo']);
        CtlModeloIa::factory()->inactivo()->create(['nombre' => 'Inactivo']);

        $this->actingAs($this->admin(), 'api')
            ->getJson('/api/modelos/catalogo')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_el_administrador_habilita_un_modelo(): void
    {
        $modelo = CtlModeloIa::factory()->inactivo()->create();
        $admin = $this->admin();

        $this->actingAs($admin, 'api')
            ->patchJson("/api/modelos/{$modelo->id}", ['activo' => true])
            ->assertOk();

        $this->assertTrue($modelo->fresh()->activo);
        $this->actingAs($admin, 'api')->getJson('/api/modelos')->assertJsonCount(1, 'data');
    }

    public function test_el_administrador_renombra_un_modelo(): void
    {
        $modelo = CtlModeloIa::factory()->create(['nombre' => 'openai/gpt-4o']);

        $this->actingAs($this->admin(), 'api')
            ->patchJson("/api/modelos/{$modelo->id}", ['nombre' => 'GPT-4o institucional'])
            ->assertOk();

        $this->assertSame('GPT-4o institucional', $modelo->fresh()->nombre);
    }

    public function test_sincroniza_desde_la_api(): void
    {
        Http::fake(['*/models' => Http::response(['data' => [['id' => 'm1']]])]);

        $this->actingAs($this->admin(), 'api')
            ->postJson('/api/modelos/sincronizar', ['activar' => true])
            ->assertOk()
            ->assertJsonPath('data.nuevos', 1)
            ->assertJsonPath('data.activos', 1);
    }

    // ── Asignación por usuario ──────────────────────────────────

    public function test_el_administrador_asigna_modelos_a_un_usuario(): void
    {
        $usuario = MntUsuario::factory()->create();
        $modelos = CtlModeloIa::factory()->count(2)->create();

        $this->actingAs($this->admin(), 'api')
            ->putJson("/api/usuarios/{$usuario->id}/modelos", ['modelo_ids' => $modelos->pluck('id')->all()])
            ->assertOk();

        $this->actingAs($usuario, 'api')->getJson('/api/modelos')->assertJsonCount(2, 'data');
    }

    public function test_asignar_una_lista_vacia_revoca_todos(): void
    {
        $usuario = MntUsuario::factory()->create();
        $modelo = CtlModeloIa::factory()->create();
        $usuario->modelos()->attach($modelo->id, ['otorgado_en' => now()]);

        $this->actingAs($this->admin(), 'api')
            ->putJson("/api/usuarios/{$usuario->id}/modelos", ['modelo_ids' => []])
            ->assertOk();

        $this->assertSame(0, $usuario->fresh()->modelos()->count());
    }

    public function test_rechaza_asignar_un_modelo_inexistente(): void
    {
        $usuario = MntUsuario::factory()->create();

        $this->actingAs($this->admin(), 'api')
            ->putJson("/api/usuarios/{$usuario->id}/modelos", ['modelo_ids' => [9999]])
            ->assertStatus(422)
            ->assertJsonPath('codigo', 'MODELO_NO_ENCONTRADO');
    }

    public function test_consulta_los_modelos_asignados_a_un_usuario(): void
    {
        $usuario = MntUsuario::factory()->create();
        $modelo = CtlModeloIa::factory()->inactivo()->create();
        $usuario->modelos()->attach($modelo->id, ['otorgado_en' => now()]);

        // Incluye los inactivos: la pantalla de administración los necesita
        $this->actingAs($this->admin(), 'api')
            ->getJson("/api/usuarios/{$usuario->id}/modelos")
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    // ── Solo ADMIN ──────────────────────────────────────────────

    public static function rutasDeAdministracion(): array
    {
        return [
            'catálogo'     => ['getJson', '/api/modelos/catalogo'],
            'sincronizar'  => ['postJson', '/api/modelos/sincronizar'],
            'habilitar'    => ['patchJson', '/api/modelos/1'],
            'ver asignados' => ['getJson', '/api/usuarios/1/modelos'],
            'asignar'      => ['putJson', '/api/usuarios/1/modelos'],
        ];
    }

    #[DataProvider('rutasDeAdministracion')]
    public function test_un_usuario_normal_no_puede_administrar(string $metodo, string $ruta): void
    {
        $usuario = MntUsuario::factory()->create();

        $this->actingAs($usuario, 'api')
            ->{$metodo}($ruta, [])
            ->assertForbidden()
            ->assertJsonPath('codigo', 'SIN_PERMISO');
    }

    public function test_las_rutas_de_administracion_exigen_autenticacion(): void
    {
        $this->getJson('/api/modelos/catalogo')->assertUnauthorized();
    }
}
