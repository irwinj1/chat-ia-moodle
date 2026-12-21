<?php

namespace Tests\Feature\Usuario;

use App\Models\MntUsuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AsignarVirtualKeyLiteLlmTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_asigna_virtual_key_cifrada_y_no_la_devuelve_en_la_respuesta(): void
    {
        $admin = MntUsuario::factory()->admin()->create();
        $docente = MntUsuario::factory()->create();
        $virtualKey = 'sk-test-only-not-a-real-secret-987654321';

        $respuesta = $this->actingAs($admin, 'api')
            ->putJson("/api/usuarios/{$docente->id}/litellm-virtual-key", ['virtual_key' => $virtualKey]);

        $respuesta->assertOk()
            ->assertJsonPath('data.configured', true)
            ->assertDontSee($virtualKey);

        $guardado = DB::table('mnt_usuario')->where('id', $docente->id)->value('litellm_virtual_key');

        $this->assertIsString($guardado);
        $this->assertNotSame($virtualKey, $guardado);
        $this->assertSame($virtualKey, $docente->fresh()->litellm_virtual_key);

        $this->actingAs($admin, 'api')
            ->getJson("/api/usuarios/{$docente->id}")
            ->assertOk()
            ->assertJsonMissingPath('data.litellm_virtual_key')
            ->assertDontSee($virtualKey);
    }

    public function test_un_docente_no_puede_asignar_virtual_keys(): void
    {
        $docente = MntUsuario::factory()->create();
        $otroDocente = MntUsuario::factory()->create();

        $this->actingAs($docente, 'api')
            ->putJson("/api/usuarios/{$otroDocente->id}/litellm-virtual-key", ['virtual_key' => 'sk-no-autorizada'])
            ->assertForbidden();

        $this->assertNull($otroDocente->fresh()->litellm_virtual_key);
    }

    public function test_admin_puede_revocar_la_virtual_key(): void
    {
        $admin = MntUsuario::factory()->admin()->create();
        $docente = MntUsuario::factory()->create(['litellm_virtual_key' => 'sk-test-old']);

        $this->actingAs($admin, 'api')
            ->putJson("/api/usuarios/{$docente->id}/litellm-virtual-key", ['virtual_key' => null])
            ->assertOk()
            ->assertJsonPath('data.configured', false);

        $this->assertNull($docente->fresh()->litellm_virtual_key);
    }

    public function test_rechaza_virtual_key_mayor_a_512_caracteres(): void
    {
        $admin = MntUsuario::factory()->admin()->create();
        $docente = MntUsuario::factory()->create();

        $this->actingAs($admin, 'api')
            ->putJson("/api/usuarios/{$docente->id}/litellm-virtual-key", ['virtual_key' => str_repeat('a', 513)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('virtual_key');
    }

    public function test_usuario_puede_configurar_consultar_y_revocar_su_propia_virtual_key(): void
    {
        $docente = MntUsuario::factory()->create();
        $virtualKey = 'sk-personal-docente-123456';

        $this->actingAs($docente, 'api')
            ->getJson('/api/perfil/litellm-virtual-key')
            ->assertOk()
            ->assertJsonPath('data.configured', false);

        $this->actingAs($docente, 'api')
            ->putJson('/api/perfil/litellm-virtual-key', ['virtual_key' => $virtualKey, 'validar' => false])
            ->assertOk()
            ->assertJsonPath('data.configured', true)
            ->assertDontSee($virtualKey);

        $this->assertSame($virtualKey, $docente->fresh()->litellm_virtual_key);

        $this->actingAs($docente, 'api')
            ->getJson('/api/perfil/litellm-virtual-key')
            ->assertOk()
            ->assertJsonPath('data.configured', true)
            ->assertDontSee($virtualKey);

        $this->actingAs($docente, 'api')
            ->putJson('/api/perfil/litellm-virtual-key', ['virtual_key' => null])
            ->assertOk()
            ->assertJsonPath('data.configured', false);

        $this->assertNull($docente->fresh()->litellm_virtual_key);
    }
}
