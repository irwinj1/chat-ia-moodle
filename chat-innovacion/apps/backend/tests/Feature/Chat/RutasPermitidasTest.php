<?php

namespace Tests\Feature\Chat;

use App\Mail\CodigoAccesoMail;
use App\Models\CtlAgente;
use App\Models\CtlAgenteVersion;
use App\Models\MntUsuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Rutas del frontend que el backend autoriza por rol, y agentes disponibles.
 *
 * El guard del router autoriza por nombre_uri y el menú sale solo de
 * allowed_routes: si el backend no envía la ruta, el usuario no la ve.
 */
class RutasPermitidasTest extends TestCase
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

    private function login(MntUsuario $usuario): array
    {
        return $this->entrar($usuario);
    }

    public function test_un_usuario_normal_solo_recibe_el_chat(): void
    {
        $usuario = MntUsuario::factory()->create();

        $datos = $this->login($usuario);
        $nombres = array_column($datos['allowed_routes'], 'nombre_uri');

        // El chat es lo único que la plataforma ofrece a un usuario; el resto
        // (inicio, usuarios, configuración) es administración.
        $this->assertSame(['chat'], $nombres);
        $this->assertSame(MntUsuario::ROL_USUARIO, $datos['rol']);
    }

    public function test_el_administrador_recibe_tambien_usuarios(): void
    {
        $admin = MntUsuario::factory()->admin()->create();

        $datos = $this->login($admin);
        $nombres = array_column($datos['allowed_routes'], 'nombre_uri');

        $this->assertContains('usuarios', $nombres);
        $this->assertSame(MntUsuario::ROL_ADMIN, $datos['rol']);
    }

    public function test_una_cuenta_desactivada_no_puede_entrar(): void
    {
        $usuario = MntUsuario::factory()->inactivo()->create();

        $this->postJson('/api/auth/login', ['email' => $usuario->email, 'password' => 'password'])
            ->assertForbidden()
            ->assertJsonPath('codigo', 'USUARIO_INACTIVO');
    }

    public function test_el_listado_de_agentes_solo_devuelve_los_activos(): void
    {
        $usuario = MntUsuario::factory()->create();
        CtlAgente::factory()->count(2)->create();
        CtlAgente::factory()->inactivo()->create();

        $this->actingAs($usuario, 'api')
            ->getJson('/api/agentes')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_el_listado_de_agentes_no_expone_el_prompt_del_sistema(): void
    {
        $usuario = MntUsuario::factory()->create();
        CtlAgente::factory()->create(['prompt_sistema' => 'instrucciones internas del agente']);

        $respuesta = $this->actingAs($usuario, 'api')->getJson('/api/agentes');

        $this->assertStringNotContainsString('instrucciones internas', $respuesta->getContent());
    }

    public function test_los_agentes_exigen_autenticacion(): void
    {
        $this->getJson('/api/agentes')->assertUnauthorized();
    }

    public function test_el_seeder_crea_los_agentes_iniciales(): void
    {
        $this->seed(\Database\Seeders\CtlAgenteSeeder::class);

        $this->assertSame(3, CtlAgente::count());
        $this->assertTrue(CtlAgente::where('nombre', 'Asistente general')->exists());
        $this->assertSame(3, CtlAgenteVersion::count());
    }

    public function test_el_seeder_crea_al_administrador_con_su_rol(): void
    {
        $this->seed(\Database\Seeders\MntUsuarioSeeder::class);

        $admin = MntUsuario::where('email', 'admin@demo.com')->firstOrFail();
        $this->assertTrue($admin->esAdmin());
    }

    public function test_el_seeder_no_crea_una_cuenta_demo_en_produccion(): void
    {
        $this->app['env'] = 'production';

        app(\Database\Seeders\MntUsuarioSeeder::class)->run();

        $this->assertDatabaseCount('mnt_usuario', 0);
    }
}
