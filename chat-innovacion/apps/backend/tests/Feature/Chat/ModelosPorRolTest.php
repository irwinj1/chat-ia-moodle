<?php

namespace Tests\Feature\Chat;

use App\Models\CtlModeloIa;
use App\Models\MntRolModelo;
use App\Models\MntUsuario;
use App\Services\ModeloIa\ModeloIaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Modelos por rol.
 *
 * El rol da la base que le toca a todo usuario con ese rol; la asignación
 * individual añade excepciones. El acceso de alguien es la UNIÓN de ambas.
 *
 * Resuelve el caso del registro público: una cuenta nueva puede chatear sin
 * que un administrador la habilite una por una.
 */
class ModelosPorRolTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): MntUsuario
    {
        return MntUsuario::factory()->admin()->create();
    }

    // ── El acceso es la unión de las dos fuentes ────────────────

    public function test_un_usuario_hereda_los_modelos_de_su_rol(): void
    {
        $modelo = CtlModeloIa::factory()->create();
        MntRolModelo::create(['rol' => MntUsuario::ROL_USUARIO, 'modelo_id' => $modelo->id]);

        $usuario = MntUsuario::factory()->create();

        // Sin una sola fila en mnt_usuario_modelo
        $permitidos = app(ModeloIaService::class)->permitidosPara($usuario->id);
        $this->assertSame([$modelo->id], $permitidos->pluck('id')->all());
    }

    public function test_suma_los_del_rol_y_los_propios_sin_duplicar(): void
    {
        $delRol    = CtlModeloIa::factory()->create(['nombre' => 'A del rol']);
        $propio    = CtlModeloIa::factory()->create(['nombre' => 'B propio']);
        $compartido = CtlModeloIa::factory()->create(['nombre' => 'C en ambos']);

        MntRolModelo::create(['rol' => MntUsuario::ROL_USUARIO, 'modelo_id' => $delRol->id]);
        MntRolModelo::create(['rol' => MntUsuario::ROL_USUARIO, 'modelo_id' => $compartido->id]);

        $usuario = MntUsuario::factory()->create();
        $usuario->modelos()->attach([$propio->id, $compartido->id], ['otorgado_en' => now()]);

        $ids = app(ModeloIaService::class)->permitidosPara($usuario->id)->pluck('id')->all();

        $this->assertCount(3, $ids);
        $this->assertEqualsCanonicalizing([$delRol->id, $propio->id, $compartido->id], $ids);
    }

    public function test_quitar_un_modelo_del_rol_no_se_lo_arrebata_a_quien_lo_tiene_aparte(): void
    {
        $modelo  = CtlModeloIa::factory()->create();
        $usuario = MntUsuario::factory()->create();

        MntRolModelo::create(['rol' => MntUsuario::ROL_USUARIO, 'modelo_id' => $modelo->id]);
        $usuario->modelos()->attach($modelo->id, ['otorgado_en' => now()]);

        app(ModeloIaService::class)->asignarARol(MntUsuario::ROL_USUARIO, []);

        $permitidos = app(ModeloIaService::class)->permitidosPara($usuario->id);
        $this->assertSame([$modelo->id], $permitidos->pluck('id')->all());
    }

    public function test_un_modelo_del_rol_pero_deshabilitado_no_se_ofrece(): void
    {
        $modelo = CtlModeloIa::factory()->inactivo()->create();
        MntRolModelo::create(['rol' => MntUsuario::ROL_USUARIO, 'modelo_id' => $modelo->id]);

        $usuario = MntUsuario::factory()->create();

        $this->assertCount(0, app(ModeloIaService::class)->permitidosPara($usuario->id));
    }

    public function test_el_rol_tambien_autoriza_a_enviar_un_mensaje(): void
    {
        $modelo = CtlModeloIa::factory()->create();
        MntRolModelo::create(['rol' => MntUsuario::ROL_USUARIO, 'modelo_id' => $modelo->id]);

        $usuario = MntUsuario::factory()->create();

        // Si autorizar() mirara solo mnt_usuario_modelo, el selector ofrecería
        // un modelo que luego el envío rechaza con 403
        $autorizado = app(ModeloIaService::class)->autorizar($usuario->id, $modelo->id);
        $this->assertSame($modelo->id, $autorizado->id);
    }

    public function test_sigue_rechazando_un_modelo_que_no_da_ni_el_rol_ni_la_asignacion(): void
    {
        $modelo  = CtlModeloIa::factory()->create();
        $usuario = MntUsuario::factory()->create();

        $this->expectExceptionMessage('No tienes acceso a este modelo');
        app(ModeloIaService::class)->autorizar($usuario->id, $modelo->id);
    }

    public function test_el_rol_de_otro_no_da_acceso(): void
    {
        $modelo = CtlModeloIa::factory()->create();
        MntRolModelo::create(['rol' => MntUsuario::ROL_ADMIN, 'modelo_id' => $modelo->id]);

        $usuario = MntUsuario::factory()->create();

        $this->assertCount(0, app(ModeloIaService::class)->permitidosPara($usuario->id));
    }

    // ── El caso que motivó la tabla ─────────────────────────────

    public function test_una_cuenta_recien_registrada_ya_puede_chatear(): void
    {
        $modelo = CtlModeloIa::factory()->create();
        MntRolModelo::create(['rol' => MntUsuario::ROL_USUARIO, 'modelo_id' => $modelo->id]);

        $this->postJson('/api/auth/registro', [
            'nombre'                => 'Nueva Persona',
            'email'                 => 'nueva@innovacion.gob.sv',
            'password'              => 'secreta123',
            'password_confirmation' => 'secreta123',
        ])->assertCreated();

        $usuario = MntUsuario::where('email', 'nueva@innovacion.gob.sv')->firstOrFail();

        $this->actingAs($usuario, 'api')
            ->getJson('/api/modelos')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    // ── Endpoints ───────────────────────────────────────────────

    public function test_el_administrador_asigna_modelos_a_un_rol(): void
    {
        $modelos = CtlModeloIa::factory()->count(2)->create();

        $this->actingAs($this->admin(), 'api')
            ->putJson('/api/roles/USUARIO/modelos', ['modelo_ids' => $modelos->pluck('id')->all()])
            ->assertOk();

        $this->assertSame(2, MntRolModelo::where('rol', MntUsuario::ROL_USUARIO)->count());
    }

    public function test_consulta_los_modelos_de_un_rol(): void
    {
        $modelo = CtlModeloIa::factory()->create();
        MntRolModelo::create(['rol' => MntUsuario::ROL_USUARIO, 'modelo_id' => $modelo->id]);

        $this->actingAs($this->admin(), 'api')
            ->getJson('/api/roles/USUARIO/modelos')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_una_lista_vacia_revoca_los_del_rol(): void
    {
        $modelo = CtlModeloIa::factory()->create();
        MntRolModelo::create(['rol' => MntUsuario::ROL_USUARIO, 'modelo_id' => $modelo->id]);

        $this->actingAs($this->admin(), 'api')
            ->putJson('/api/roles/USUARIO/modelos', ['modelo_ids' => []])
            ->assertOk();

        $this->assertSame(0, MntRolModelo::where('rol', MntUsuario::ROL_USUARIO)->count());
    }

    public function test_reasignar_no_duplica_ni_pierde_lo_que_ya_estaba(): void
    {
        $uno = CtlModeloIa::factory()->create();
        $dos = CtlModeloIa::factory()->create();
        MntRolModelo::create(['rol' => MntUsuario::ROL_USUARIO, 'modelo_id' => $uno->id]);

        $servicio = app(ModeloIaService::class);
        $servicio->asignarARol(MntUsuario::ROL_USUARIO, [$uno->id, $dos->id]);
        $servicio->asignarARol(MntUsuario::ROL_USUARIO, [$uno->id, $dos->id]);

        $this->assertSame(2, MntRolModelo::where('rol', MntUsuario::ROL_USUARIO)->count());
    }

    public function test_rechaza_un_modelo_inexistente(): void
    {
        $this->actingAs($this->admin(), 'api')
            ->putJson('/api/roles/USUARIO/modelos', ['modelo_ids' => [9999]])
            ->assertStatus(422)
            ->assertJsonPath('codigo', 'MODELO_NO_ENCONTRADO');
    }

    public function test_rechaza_un_rol_que_no_existe(): void
    {
        $this->actingAs($this->admin(), 'api')
            ->putJson('/api/roles/SUPERADMIN/modelos', ['modelo_ids' => []])
            ->assertStatus(422)
            ->assertJsonValidationErrors('rol');
    }

    public function test_borrar_un_modelo_borra_sus_filas_de_rol(): void
    {
        $modelo = CtlModeloIa::factory()->create();
        MntRolModelo::create(['rol' => MntUsuario::ROL_USUARIO, 'modelo_id' => $modelo->id]);

        $modelo->delete();

        $this->assertSame(0, MntRolModelo::count());
    }

    // ── Solo ADMIN ──────────────────────────────────────────────

    public static function rutasDeRol(): array
    {
        return [
            'consultar' => ['getJson', '/api/roles/USUARIO/modelos'],
            'asignar'   => ['putJson', '/api/roles/USUARIO/modelos'],
        ];
    }

    #[DataProvider('rutasDeRol')]
    public function test_un_usuario_normal_no_puede_administrar_los_modelos_de_un_rol(string $metodo, string $ruta): void
    {
        $this->actingAs(MntUsuario::factory()->create(), 'api')
            ->{$metodo}($ruta, [])
            ->assertForbidden()
            ->assertJsonPath('codigo', 'SIN_PERMISO');
    }

    public function test_exigen_autenticacion(): void
    {
        $this->getJson('/api/roles/USUARIO/modelos')->assertUnauthorized();
    }
}
