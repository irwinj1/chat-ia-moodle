<?php

namespace Tests\Feature\Chat;

use App\Models\CtlAgente;
use App\Models\CtlModeloIa;
use App\Models\MntConversacion;
use App\Models\MntMensaje;
use App\Models\MntUsuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Las migraciones del módulo de chat corren y los modelos se relacionan
 * como define el plan de arquitectura (§7).
 */
class EsquemaChatTest extends TestCase
{
    use RefreshDatabase;

    public function test_crea_las_tablas_del_modulo(): void
    {
        foreach (['ctl_modelo_ia', 'ctl_agente', 'mnt_usuario_modelo', 'mnt_conversacion', 'mnt_mensaje'] as $tabla) {
            $this->assertTrue(Schema::hasTable($tabla), "Falta la tabla {$tabla}");
        }

        $this->assertTrue(Schema::hasColumns('mnt_usuario', ['rol', 'activo']));
    }

    public function test_el_usuario_nace_como_usuario_activo(): void
    {
        $usuario = MntUsuario::factory()->create();

        $this->assertSame(MntUsuario::ROL_USUARIO, $usuario->rol);
        $this->assertTrue($usuario->activo);
        $this->assertFalse($usuario->esAdmin());
    }

    public function test_reconoce_al_administrador(): void
    {
        $admin = MntUsuario::factory()->create(['rol' => MntUsuario::ROL_ADMIN]);

        $this->assertTrue($admin->esAdmin());
    }

    public function test_asigna_modelos_a_un_usuario(): void
    {
        $usuario = MntUsuario::factory()->create();
        $modelos = CtlModeloIa::factory()->count(2)->create();

        $usuario->modelos()->sync($modelos->pluck('id'));

        $this->assertCount(2, $usuario->fresh()->modelos);
        $this->assertSame(1, $modelos->first()->usuarios()->count());
    }

    public function test_una_conversacion_guarda_sus_mensajes(): void
    {
        $conversacion = MntConversacion::factory()->create();

        MntMensaje::factory()->create([
            'conversacion_id' => $conversacion->id,
            'contenido'       => '¿Cuál es la capital de El Salvador?',
        ]);
        MntMensaje::factory()->delAsistente()->create([
            'conversacion_id' => $conversacion->id,
            'contenido'       => 'San Salvador.',
        ]);

        $mensajes = $conversacion->fresh()->mensajes;

        $this->assertCount(2, $mensajes);
        $this->assertSame(MntMensaje::ROL_USUARIO, $mensajes->first()->rol);
        $this->assertSame(MntMensaje::ROL_ASISTENTE, $mensajes->last()->rol);
        $this->assertSame(MntMensaje::ESTADO_COMPLETO, $mensajes->last()->estado);
    }

    public function test_un_mensaje_no_tiene_updated_at(): void
    {
        $mensaje = MntMensaje::factory()->create();

        $this->assertNotNull($mensaje->created_at);
        $this->assertFalse(Schema::hasColumn('mnt_mensaje', 'updated_at'));
    }

    public function test_borrar_la_conversacion_borra_sus_mensajes(): void
    {
        $conversacion = MntConversacion::factory()->create();
        MntMensaje::factory()->count(3)->create(['conversacion_id' => $conversacion->id]);

        $conversacion->delete();

        $this->assertSame(0, MntMensaje::where('conversacion_id', $conversacion->id)->count());
    }

    public function test_el_agente_puede_declarar_un_modelo_preferido(): void
    {
        $modelo = CtlModeloIa::factory()->create();
        $agente = CtlAgente::factory()->create(['modelo_id' => $modelo->id]);

        $this->assertTrue($agente->modelo->is($modelo));
        $this->assertSame(0.70, $agente->temperatura);
    }

    public function test_los_modelos_nuevos_del_proxy_quedan_inactivos_por_defecto(): void
    {
        // La factory los crea activos a propósito; el valor por defecto de la
        // tabla es false para que un modelo nuevo no se exponga sin revisión.
        $modelo = CtlModeloIa::create([
            'nombre'       => 'Modelo recién descubierto',
            'clave_modelo' => 'proveedor/modelo-nuevo',
        ]);

        $this->assertFalse($modelo->fresh()->activo);
    }

    public function test_los_modelos_del_dominio_estan_registrados_como_planos(): void
    {
        // Los Models quedan planos en app/Models (AGENTS.md, "Capas por módulo")
        foreach ([CtlModeloIa::class, CtlAgente::class, MntConversacion::class, MntMensaje::class] as $clase) {
            $this->assertStringStartsWith('App\\Models\\', $clase);
            $this->assertTrue(class_exists($clase));
        }
    }
}
