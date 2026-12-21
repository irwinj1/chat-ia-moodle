<?php

namespace Tests\Feature\Usuario;

use App\Mail\CodigoAccesoMail;
use App\Mail\CuentaActivadaMail;
use App\Models\CtlModeloIa;
use App\Models\CtlPermiso;
use App\Models\CtlRol;
use App\Models\MntRolModelo;
use App\Models\MntUsuario;
use Database\Seeders\CtlRolPermisoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Cobertura integral de RBAC multi-rol, permisos granulares, flujo de
 * aprobación/rechazo con re-solicitud y dashboard real.
 */
class RbacYAprobacionRegistroTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CtlRolPermisoSeeder::class);
        Mail::fake();
    }

    public function test_registro_nace_pendiente_se_aprueba_con_roles_y_envia_correo_de_activacion(): void
    {
        $admin = MntUsuario::factory()->admin()->create();
        $rolDocente = CtlRol::where('codigo', CtlRol::CODIGO_DOCENTE)->firstOrFail();
        $modelo = CtlModeloIa::factory()->create();
        MntRolModelo::create(['rol' => CtlRol::CODIGO_DOCENTE, 'modelo_id' => $modelo->id]);

        $this->postJson('/api/auth/registro', [
            'nombre' => 'Ana Docente',
            'email'  => 'ana.docente@institucion.edu',
        ])->assertCreated();

        $pendiente = MntUsuario::where('email', 'ana.docente@institucion.edu')->firstOrFail();
        $this->assertSame(MntUsuario::ESTADO_PENDIENTE, $pendiente->estado_registro);
        $this->assertFalse($pendiente->activo);
        Mail::assertNotSent(CodigoAccesoMail::class);

        $this->actingAs($admin, 'api')
            ->postJson("/api/usuarios/{$pendiente->id}/aprobar", [
                'rol_ids' => [$rolDocente->id],
            ])
            ->assertOk()
            ->assertJsonPath('data.estado_registro', MntUsuario::ESTADO_APROBADO)
            ->assertJsonPath('data.activo', true);

        Mail::assertSent(CuentaActivadaMail::class, fn (CuentaActivadaMail $m) => $m->hasTo('ana.docente@institucion.edu'));

        // Al aprobar con rol DOCENTE, hereda automáticamente los modelos asignados al rol DOCENTE.
        $this->actingAs($pendiente->fresh(), 'api')
            ->getJson('/api/modelos')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        // Ahora sí puede solicitar código de acceso.
        $this->postJson('/api/auth/codigo/solicitar', ['email' => 'ana.docente@institucion.edu'])->assertOk();
        Mail::assertSent(CodigoAccesoMail::class);
    }

    public function test_correo_rechazado_puede_volver_a_enviar_solicitud(): void
    {
        $admin = MntUsuario::factory()->admin()->create();

        $this->postJson('/api/auth/registro', [
            'nombre' => 'Carlos Estudiante',
            'email'  => 'carlos@institucion.edu',
        ])->assertCreated();

        $usuario = MntUsuario::where('email', 'carlos@institucion.edu')->firstOrFail();

        $this->actingAs($admin, 'api')
            ->postJson("/api/usuarios/{$usuario->id}/rechazar", ['motivo' => 'Datos incompletos'])
            ->assertOk()
            ->assertJsonPath('data.estado_registro', MntUsuario::ESTADO_RECHAZADO)
            ->assertJsonPath('data.activo', false);

        // El mismo correo puede volver a solicitar registro y regresa a pendiente.
        $this->postJson('/api/auth/registro', [
            'nombre' => 'Carlos Estudiante Actualizado',
            'email'  => 'carlos@institucion.edu',
        ])->assertCreated();

        $actualizado = $usuario->fresh();
        $this->assertSame(MntUsuario::ESTADO_PENDIENTE, $actualizado->estado_registro);
        $this->assertSame('Carlos Estudiante Actualizado', $actualizado->nombre);
        $this->assertNull($actualizado->motivo_rechazo);
        $this->assertFalse($actualizado->activo);
    }

    public function test_coordinador_de_carrera_puede_ver_usuarios_y_dashboard_pero_no_aprobar_ni_editar(): void
    {
        $coordinador = MntUsuario::factory()->create();
        $rolCoord = CtlRol::where('codigo', CtlRol::CODIGO_COORDINADOR_CARRERA)->firstOrFail();
        $coordinador->roles()->sync([$rolCoord->id => ['asignado_en' => now()]]);

        $pendiente = MntUsuario::factory()->pendiente()->create();
        $rolDocente = CtlRol::where('codigo', CtlRol::CODIGO_DOCENTE)->firstOrFail();

        // Puede ver dashboard y listar usuarios
        $this->actingAs($coordinador, 'api')->getJson('/api/dashboard/resumen')->assertOk();
        $this->actingAs($coordinador, 'api')->getJson('/api/usuarios')->assertOk();

        // No puede aprobar, rechazar ni editar
        $this->actingAs($coordinador, 'api')
            ->postJson("/api/usuarios/{$pendiente->id}/aprobar", ['rol_ids' => [$rolDocente->id]])
            ->assertForbidden()
            ->assertJsonPath('codigo', 'SIN_PERMISO');

        $this->actingAs($coordinador, 'api')
            ->postJson("/api/usuarios/{$pendiente->id}/rechazar")
            ->assertForbidden();

        $this->actingAs($coordinador, 'api')
            ->postJson("/api/usuarios/{$pendiente->id}", ['nombre' => 'Editado sin permiso'])
            ->assertForbidden();
    }

    public function test_usuario_con_permiso_directo_de_editar_puede_editar_sin_poder_aprobar_ni_asignar_admin(): void
    {
        $editor = MntUsuario::factory()->create();
        $permisoEditar = CtlPermiso::where('codigo', CtlPermiso::USUARIOS_EDITAR)->firstOrFail();
        $editor->permisosDirectos()->sync([$permisoEditar->id => ['asignado_en' => now()]]);

        $objetivo = MntUsuario::factory()->create(['nombre' => 'Nombre Viejo']);
        $rolAdmin = CtlRol::where('codigo', CtlRol::CODIGO_ADMIN)->firstOrFail();

        // Puede editar información básica
        $this->actingAs($editor, 'api')
            ->postJson("/api/usuarios/{$objetivo->id}", ['nombre' => 'Nombre Corregido'])
            ->assertOk();
        $this->assertSame('Nombre Corregido', $objetivo->fresh()->nombre);

        // No puede escalar privilegios asignando rol ADMIN
        $this->actingAs($editor, 'api')
            ->postJson("/api/usuarios/{$objetivo->id}", ['rol_ids' => [$rolAdmin->id]])
            ->assertForbidden();
    }
}
