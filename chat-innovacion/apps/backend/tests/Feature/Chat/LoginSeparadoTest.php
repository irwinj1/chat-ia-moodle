<?php

namespace Tests\Feature\Chat;

use App\Mail\CodigoAccesoMail;
use App\Models\MntUsuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Dos entradas separadas.
 *
 * - `/login` con correo y código: la de los usuarios.
 * - `/acceso-admin` con correo y contraseña: solo administradores.
 *
 * Un ADMIN puede usar las dos. Se le deja el código a propósito: si olvida
 * la contraseña, su buzón institucional es la única vía que le queda, y
 * exigir acceso a ese buzón no es más débil que una clave.
 */
class LoginSeparadoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    private function codigoDe(MntUsuario $usuario): string
    {
        $this->postJson('/api/auth/codigo/solicitar', ['email' => $usuario->email])->assertOk();

        $codigo = null;
        Mail::assertSent(CodigoAccesoMail::class, function (CodigoAccesoMail $mail) use (&$codigo) {
            $codigo = $mail->codigo;

            return true;
        });

        return (string) $codigo;
    }

    // ── La entrada con contraseña es solo del ADMIN ─────────────

    public function test_el_administrador_entra_con_su_contrasena(): void
    {
        $admin = MntUsuario::factory()->admin()->create();

        $this->postJson('/api/auth/login', ['email' => $admin->email, 'password' => 'password'])
            ->assertOk()
            ->assertJsonPath('data.rol', MntUsuario::ROL_ADMIN);
    }

    public function test_un_usuario_normal_no_entra_con_contrasena(): void
    {
        // Aunque la contraseña sea correcta: esa puerta no es suya
        $usuario = MntUsuario::factory()->create();

        $this->postJson('/api/auth/login', ['email' => $usuario->email, 'password' => 'password'])
            ->assertForbidden()
            ->assertJsonPath('codigo', 'REQUIERE_ADMIN');
    }

    public function test_el_mensaje_le_dice_al_usuario_por_donde_entrar(): void
    {
        $usuario = MntUsuario::factory()->create();

        $respuesta = $this->postJson('/api/auth/login', [
            'email'    => $usuario->email,
            'password' => 'password',
        ]);

        $this->assertStringContainsString('código', $respuesta->json('message'));
    }

    public function test_una_contrasena_incorrecta_de_admin_sigue_siendo_401(): void
    {
        $admin = MntUsuario::factory()->admin()->create();

        $this->postJson('/api/auth/login', ['email' => $admin->email, 'password' => 'otra-cosa'])
            ->assertUnauthorized()
            ->assertJsonPath('codigo', 'CREDENCIALES_INVALIDAS');
    }

    public function test_un_admin_desactivado_no_entra_con_contrasena(): void
    {
        $admin = MntUsuario::factory()->admin()->inactivo()->create();

        $this->postJson('/api/auth/login', ['email' => $admin->email, 'password' => 'password'])
            ->assertForbidden()
            ->assertJsonPath('codigo', 'USUARIO_INACTIVO');
    }

    // ── La entrada con código sirve a los dos ───────────────────

    public function test_un_usuario_entra_con_su_codigo(): void
    {
        $usuario = MntUsuario::factory()->create();

        $this->postJson('/api/auth/codigo/verificar', [
            'email'  => $usuario->email,
            'codigo' => $this->codigoDe($usuario),
        ])->assertOk();
    }

    public function test_el_administrador_tambien_puede_entrar_con_codigo(): void
    {
        // Si olvida la contraseña, el correo es su única vía
        $admin = MntUsuario::factory()->admin()->create();

        $this->postJson('/api/auth/codigo/verificar', [
            'email'  => $admin->email,
            'codigo' => $this->codigoDe($admin),
        ])
            ->assertOk()
            ->assertJsonPath('data.rol', MntUsuario::ROL_ADMIN);
    }

    public function test_el_rol_decide_el_menu_entre_por_donde_entre(): void
    {
        $admin = MntUsuario::factory()->admin()->create();

        $porCodigo = $this->postJson('/api/auth/codigo/verificar', [
            'email'  => $admin->email,
            'codigo' => $this->codigoDe($admin),
        ])->assertOk();

        $porClave = $this->postJson('/api/auth/login', [
            'email'    => $admin->email,
            'password' => 'password',
        ])->assertOk();

        $this->assertSame(
            array_column($porCodigo->json('data.allowed_routes'), 'nombre_uri'),
            array_column($porClave->json('data.allowed_routes'), 'nombre_uri'),
        );
    }
}
