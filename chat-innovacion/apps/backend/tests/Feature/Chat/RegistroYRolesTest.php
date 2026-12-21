<?php

namespace Tests\Feature\Chat;

use App\Models\MntUsuario;
use App\Mail\CodigoAccesoMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Registro público y gestión del rol.
 *
 * Lo que se protege aquí es la escalada de privilegios: nadie debe poder
 * darse a sí mismo el rol ADMIN, ni al registrarse ni administrando usuarios.
 */
class RegistroYRolesTest extends TestCase
{
    use RefreshDatabase;

    private array $cuenta = [
        'nombre' => 'Nueva Persona',
        'email'  => 'nueva@innovacion.gob.sv',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        // El registro envía el primer código de acceso
        Mail::fake();
    }

    // ── Registro público ────────────────────────────────────────

    public function test_cualquiera_puede_registrarse(): void
    {
        $this->postJson('/api/auth/registro', $this->cuenta)->assertCreated();

        $this->assertDatabaseHas('mnt_usuario', ['email' => 'nueva@innovacion.gob.sv']);
    }

    public function test_el_registro_no_envia_codigo_hasta_ser_aprobado(): void
    {
        $this->postJson('/api/auth/registro', $this->cuenta)->assertCreated();

        Mail::assertNotSent(CodigoAccesoMail::class);
    }

    public function test_el_registro_no_abre_sesion(): void
    {
        // Hay que aprobar primero la cuenta antes de poder iniciar sesión
        $respuesta = $this->postJson('/api/auth/registro', $this->cuenta)->assertCreated();

        $this->assertNull($respuesta->json('data.token'));
    }

    public function test_no_pide_contrasena(): void
    {
        // Se entra con código: una contraseña sería un dato que nunca se usa
        $this->postJson('/api/auth/registro', $this->cuenta)->assertCreated();
    }

    public function test_la_cuenta_registrada_nace_pendiente_e_inactiva(): void
    {
        $this->postJson('/api/auth/registro', $this->cuenta)->assertCreated();

        $usuario = MntUsuario::where('email', 'nueva@innovacion.gob.sv')->firstOrFail();
        $this->assertSame(MntUsuario::ROL_USUARIO, $usuario->rol);
        $this->assertSame(MntUsuario::ESTADO_PENDIENTE, $usuario->estado_registro);
        $this->assertFalse($usuario->activo);
    }

    public function test_no_puede_registrarse_como_administrador(): void
    {
        // Aunque mande el rol, el servidor lo ignora: lo fija AuthService
        $this->postJson('/api/auth/registro', [...$this->cuenta, 'rol' => MntUsuario::ROL_ADMIN])
            ->assertCreated();


        $usuario = MntUsuario::where('email', 'nueva@innovacion.gob.sv')->firstOrFail();
        $this->assertSame(MntUsuario::ROL_USUARIO, $usuario->rol);
        $this->assertFalse($usuario->esAdmin());
    }

    public function test_guarda_una_contrasena_aleatoria_que_nadie_conoce(): void
    {
        // La columna es NOT NULL y el guard la espera, pero no sirve para
        // entrar: el acceso es por código
        $this->postJson('/api/auth/registro', $this->cuenta)->assertCreated();

        $usuario = MntUsuario::where('email', 'nueva@innovacion.gob.sv')->firstOrFail();
        $this->assertNotEmpty($usuario->password);
    }

    public function test_exige_nombre_y_correo(): void
    {
        $this->postJson('/api/auth/registro', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['nombre', 'email']);
    }

    public function test_rechaza_un_correo_repetido(): void
    {
        MntUsuario::factory()->create(['email' => 'nueva@innovacion.gob.sv']);

        $this->postJson('/api/auth/registro', $this->cuenta)
            ->assertStatus(422)
            ->assertJsonValidationErrors('email');
    }

    public function test_el_registrado_no_recibe_codigo_mientras_este_pendiente(): void
    {
        $this->postJson('/api/auth/registro', $this->cuenta)->assertCreated();

        $this->postJson('/api/auth/codigo/solicitar', ['email' => $this->cuenta['email']])->assertOk();
        Mail::assertNotSent(CodigoAccesoMail::class);
    }

    // ── El menú según el rol ────────────────────────────────────

    public function test_un_usuario_solo_ve_el_chat(): void
    {
        $usuario = MntUsuario::factory()->create();

        // Un usuario entra por código: el login con contraseña es del ADMIN
        $this->postJson('/api/auth/codigo/solicitar', ['email' => $usuario->email])->assertOk();

        $codigo = null;
        Mail::assertSent(CodigoAccesoMail::class, function (CodigoAccesoMail $mail) use (&$codigo) {
            $codigo = $mail->codigo;

            return true;
        });

        $respuesta = $this->postJson('/api/auth/codigo/verificar', [
            'email'  => $usuario->email,
            'codigo' => $codigo,
        ]);

        $this->assertSame(['chat'], array_column($respuesta->json('data.allowed_routes'), 'nombre_uri'));
    }

    public function test_un_administrador_ve_todo(): void
    {
        $admin = MntUsuario::factory()->admin()->create();

        $respuesta = $this->postJson('/api/auth/login', ['email' => $admin->email, 'password' => 'password']);

        $this->assertSame(
            ['chat', 'home', 'usuarios', 'configuracion'],
            array_column($respuesta->json('data.allowed_routes'), 'nombre_uri'),
        );
    }

    // ── Cambiar el rol: solo un ADMIN ───────────────────────────

    public function test_el_administrador_cambia_el_rol_de_otro(): void
    {
        $admin   = MntUsuario::factory()->admin()->create();
        $usuario = MntUsuario::factory()->create();

        $this->actingAs($admin, 'api')
            ->post("/api/usuarios/{$usuario->id}", ['rol' => MntUsuario::ROL_ADMIN])
            ->assertOk();

        $this->assertTrue($usuario->fresh()->esAdmin());
    }

    public function test_el_administrador_desactiva_a_otro(): void
    {
        $admin   = MntUsuario::factory()->admin()->create();
        $usuario = MntUsuario::factory()->create();

        $this->actingAs($admin, 'api')
            ->post("/api/usuarios/{$usuario->id}", ['activo' => false])
            ->assertOk();

        $this->assertFalse($usuario->fresh()->activo);
    }

    public function test_un_usuario_normal_no_puede_administrar_usuarios(): void
    {
        $usuario = MntUsuario::factory()->create();
        $otro    = MntUsuario::factory()->create();

        $this->actingAs($usuario, 'api')
            ->post("/api/usuarios/{$otro->id}", ['rol' => MntUsuario::ROL_ADMIN])
            ->assertForbidden()
            ->assertJsonPath('codigo', 'SIN_PERMISO');

        $this->assertFalse($otro->fresh()->esAdmin());
    }

    public function test_un_usuario_normal_no_puede_crear_un_administrador(): void
    {
        $usuario = MntUsuario::factory()->create();

        $this->actingAs($usuario, 'api')
            ->postJson('/api/usuarios', [
                'nombre'   => 'Intruso',
                'email'    => 'intruso@demo.com',
                'password' => 'secreta123',
                'rol'      => MntUsuario::ROL_ADMIN,
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('mnt_usuario', ['email' => 'intruso@demo.com']);
    }

    public function test_un_usuario_normal_no_puede_listar_usuarios(): void
    {
        $usuario = MntUsuario::factory()->create();

        $this->actingAs($usuario, 'api')->getJson('/api/usuarios')->assertForbidden();
    }

    // ── Protección del propio administrador ─────────────────────

    public function test_un_administrador_no_puede_quitarse_su_propio_rol(): void
    {
        $admin = MntUsuario::factory()->admin()->create();

        $this->actingAs($admin, 'api')
            ->post("/api/usuarios/{$admin->id}", ['rol' => MntUsuario::ROL_USUARIO])
            ->assertStatus(422)
            ->assertJsonPath('codigo', 'ROL_PROPIO_NO_MODIFICABLE');

        $this->assertTrue($admin->fresh()->esAdmin());
    }

    public function test_un_administrador_no_puede_desactivarse_a_si_mismo(): void
    {
        $admin = MntUsuario::factory()->admin()->create();

        $this->actingAs($admin, 'api')
            ->post("/api/usuarios/{$admin->id}", ['activo' => false])
            ->assertStatus(422)
            ->assertJsonPath('codigo', 'USUARIO_PROPIO_NO_DESACTIVABLE');

        $this->assertTrue($admin->fresh()->activo);
    }

    public function test_un_administrador_si_puede_editar_su_propio_nombre(): void
    {
        $admin = MntUsuario::factory()->admin()->create();

        $this->actingAs($admin, 'api')
            ->post("/api/usuarios/{$admin->id}", ['nombre' => 'Nombre Nuevo'])
            ->assertOk();

        $this->assertSame('Nombre Nuevo', $admin->fresh()->nombre);
    }

    public function test_rechaza_un_rol_que_no_existe(): void
    {
        $admin   = MntUsuario::factory()->admin()->create();
        $usuario = MntUsuario::factory()->create();

        $this->actingAs($admin, 'api')
            ->post("/api/usuarios/{$usuario->id}", ['rol' => 'SUPERADMIN'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('rol');
    }
}
