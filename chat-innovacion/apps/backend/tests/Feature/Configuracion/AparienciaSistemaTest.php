<?php

namespace Tests\Feature\Configuracion;

use App\Models\CtlConfiguracionSistema;
use App\Models\MntUsuario;
use Database\Seeders\CtlRolPermisoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AparienciaSistemaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CtlRolPermisoSeeder::class);
    }

    public function test_apariencia_es_publica_y_devuelve_valores_por_defecto_neutros(): void
    {
        $respuesta = $this->getJson('/api/sistema/apariencia')
            ->assertOk()
            ->assertJsonPath('data.nombre_plataforma', CtlConfiguracionSistema::DEFAULTS['nombre_plataforma'])
            ->assertJsonPath('data.nombre_institucion', CtlConfiguracionSistema::DEFAULTS['nombre_institucion'])
            ->assertJsonPath('data.logo_principal_url', null)
            ->assertJsonPath('data.login_imagen_url', null);

        $this->assertStringNotContainsStringIgnoringCase('innovacion', $respuesta->getContent());
    }

    public function test_administrador_personaliza_textos_y_sube_logo_e_imagen_del_login(): void
    {
        Storage::fake('local');
        $admin = MntUsuario::factory()->admin()->create();

        $logo = UploadedFile::fake()->image('logo.png', 200, 80);
        $portada = UploadedFile::fake()->image('portada.jpg', 800, 600);

        $respuesta = $this->actingAs($admin, 'api')
            ->post('/api/sistema/apariencia', [
                'nombre_plataforma'       => 'Campus IA',
                'nombre_institucion'      => 'Universidad Nacional',
                'login_panel_titulo'      => 'Bienvenido al Campus IA',
                'login_panel_subtitulo'   => 'Herramientas académicas con IA.',
                'login_form_titulo'       => 'Acceso institucional',
                'login_form_subtitulo'    => 'Usa tu correo universitario.',
                'login_boton_texto'       => 'Solicitar acceso',
                'registro_form_titulo'    => 'Nuevo ingreso',
                'registro_form_subtitulo' => 'Solicita la activación de tu cuenta.',
                'logo_principal'          => $logo,
                'login_imagen'            => $portada,
            ])
            ->assertOk()
            ->assertJsonPath('data.nombre_plataforma', 'Campus IA')
            ->assertJsonPath('data.nombre_institucion', 'Universidad Nacional')
            ->assertJsonPath('data.login_boton_texto', 'Solicitar acceso');

        $this->assertNotNull($respuesta->json('data.logo_principal_url'));
        $this->assertNotNull($respuesta->json('data.login_imagen_url'));

        $this->get('/api/sistema/apariencia/imagen/logo')->assertOk();
        $this->get('/api/sistema/apariencia/imagen/login')->assertOk();
    }

    public function test_usuario_sin_permiso_no_puede_modificar_apariencia(): void
    {
        $usuario = MntUsuario::factory()->create();

        $this->actingAs($usuario, 'api')
            ->postJson('/api/sistema/apariencia', ['nombre_plataforma' => 'No autorizado'])
            ->assertForbidden()
            ->assertJsonPath('codigo', 'SIN_PERMISO');
    }

    public function test_rechaza_svg_para_evitar_xss(): void
    {
        Storage::fake('local');
        $admin = MntUsuario::factory()->admin()->create();
        $svg = UploadedFile::fake()->create('malicioso.svg', 10, 'image/svg+xml');

        $this->actingAs($admin, 'api')
            ->post('/api/sistema/apariencia', ['logo_principal' => $svg])
            ->assertStatus(422)
            ->assertJsonValidationErrors('logo_principal');
    }
}
