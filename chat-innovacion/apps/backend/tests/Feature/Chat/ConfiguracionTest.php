<?php

namespace Tests\Feature\Chat;

use App\Mail\CodigoAccesoMail;
use App\Models\MntUsuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * La pantalla de configuración: su ruta en el menú y lo que necesita del API.
 */
class ConfiguracionTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Entra por la vía que le corresponde al rol: un ADMIN con contraseña,
     * un usuario con el código que recibe por correo.
     */
    private function entrar(MntUsuario $usuario): array
    {
        if ($usuario->esAdmin()) {
            $respuesta = $this->postJson('/api/auth/login', [
                'email'    => $usuario->email,
                'password' => 'password',
            ]);

            return $respuesta->json('data') ?? [];
        }

        Mail::fake();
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

        return $respuesta->json('data') ?? [];
    }

    private function rutasDe(MntUsuario $usuario): array
    {
        return array_column($this->entrar($usuario)['allowed_routes'] ?? [], 'nombre_uri');
    }

    public function test_el_administrador_ve_configuracion_en_el_menu(): void
    {
        $rutas = $this->rutasDe(MntUsuario::factory()->admin()->create());

        $this->assertContains('configuracion', $rutas);
    }

    public function test_un_usuario_normal_no_ve_configuracion(): void
    {
        $rutas = $this->rutasDe(MntUsuario::factory()->create());

        $this->assertNotContains('configuracion', $rutas);
    }

    public function test_el_listado_de_usuarios_expone_el_rol(): void
    {
        $admin = MntUsuario::factory()->admin()->create();

        // La pantalla avisa de que un ADMIN usa todos los modelos habilitados
        // sin asignación explícita, así que necesita saber el rol de cada uno.
        $this->actingAs($admin, 'api')
            ->getJson('/api/usuarios')
            ->assertOk()
            ->assertJsonPath('data.0.rol', MntUsuario::ROL_ADMIN)
            ->assertJsonPath('data.0.activo', true);
    }

    public function test_el_listado_de_usuarios_no_expone_la_contrasena(): void
    {
        $admin = MntUsuario::factory()->admin()->create();

        $respuesta = $this->actingAs($admin, 'api')->getJson('/api/usuarios');

        $this->assertArrayNotHasKey('password', $respuesta->json('data.0'));
    }
}
