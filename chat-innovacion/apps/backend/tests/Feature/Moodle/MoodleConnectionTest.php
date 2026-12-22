<?php

namespace Tests\Feature\Moodle;

use App\Models\MntMoodleConexion;
use App\Models\MntUsuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MoodleConnectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['moodle.instances' => [
            'principal' => 'https://moodle.example.edu',
        ]]);
    }

    public function test_valida_y_guarda_el_token_cifrado_sin_exponerlo(): void
    {
        Http::fake([
            'https://moodle.example.edu/webservice/rest/server.php' => Http::response([
                'userid' => 41,
                'username' => 'docente.demo',
                'fullname' => 'Docente Demo',
            ]),
        ]);

        $usuario = MntUsuario::factory()->create();
        $token = 'moodle-token-de-prueba';

        $respuesta = $this->actingAs($usuario, 'api')
            ->postJson('/api/moodle/connections', [
                'instance_key' => 'principal',
                'token' => $token,
            ]);

        $respuesta->assertCreated()
            ->assertJsonPath('data.instance_key', 'principal')
            ->assertJsonPath('data.moodle_user_id', 41)
            ->assertJsonPath('data.username', 'docente.demo')
            ->assertJsonPath('data.status', 'active')
            ->assertDontSee($token);

        $conexion = MntMoodleConexion::query()->where('usuario_id', $usuario->id)->firstOrFail();
        $this->assertSame($token, $conexion->token_encrypted);
        $this->assertDatabaseMissing('mnt_moodle_conexion', ['token_encrypted' => $token]);

        Http::assertSent(fn ($request) =>
            $request->url() === 'https://moodle.example.edu/webservice/rest/server.php'
            && $request['wsfunction'] === 'core_webservice_get_site_info'
            && $request['wstoken'] === $token
            && $request['moodlewsrestformat'] === 'json'
        );
    }

    public function test_no_acepta_una_instancia_fuera_de_la_lista_autorizada(): void
    {
        Http::fake();
        $usuario = MntUsuario::factory()->create();

        $this->actingAs($usuario, 'api')
            ->postJson('/api/moodle/connections', [
                'instance_key' => 'externa',
                'token' => 'token-no-valido',
            ])
            ->assertUnprocessable()
            ->assertJsonPath('codigo', 'MOODLE_INSTANCIA_NO_AUTORIZADA');

        Http::assertNothingSent();
        $this->assertDatabaseCount('mnt_moodle_conexion', 0);
    }

    public function test_no_persiste_un_token_rechazado_por_moodle(): void
    {
        Http::fake([
            'https://moodle.example.edu/webservice/rest/server.php' => Http::response([
                'exception' => 'moodle_exception',
                'errorcode' => 'invalidtoken',
                'message' => 'Invalid token',
            ]),
        ]);

        $usuario = MntUsuario::factory()->create();

        $this->actingAs($usuario, 'api')
            ->postJson('/api/moodle/connections', [
                'instance_key' => 'principal',
                'token' => 'token-rechazado',
            ])
            ->assertUnprocessable()
            ->assertJsonPath('codigo', 'MOODLE_TOKEN_INVALIDO');

        $this->assertDatabaseCount('mnt_moodle_conexion', 0);
    }

    public function test_informa_claramente_cuando_se_envia_un_pat_en_lugar_de_token_web_service(): void
    {
        Http::fake([
            'https://moodle.example.edu/webservice/rest/server.php' => Http::response([
                'exception' => 'core\\exception\\moodle_exception',
                'errorcode' => 'invalidtoken',
                'message'   => 'Invalid token - token not found',
            ]),
        ]);

        $usuario = MntUsuario::factory()->create();

        $res = $this->actingAs($usuario, 'api')
            ->postJson('/api/moodle/connections', [
                'instance_key' => 'principal',
                'token'        => 'pat_ejemplo_de_personal_access_token',
            ])
            ->assertUnprocessable()
            ->assertJsonPath('codigo', 'MOODLE_TOKEN_INVALIDO');

        $this->assertStringContainsString('Personal Access Token (pat_...)', (string) $res->json('message'));
    }

    public function test_las_conexiones_son_privadas_por_usuario(): void
    {
        $usuarioA = MntUsuario::factory()->create();
        $usuarioB = MntUsuario::factory()->create();

        MntMoodleConexion::query()->create([
            'usuario_id' => $usuarioA->id,
            'instance_key' => 'principal',
            'moodle_user_id' => 41,
            'username' => 'docente.a',
            'fullname' => 'Docente A',
            'token_encrypted' => 'token-a',
            'status' => 'active',
            'last_validated_at' => now(),
        ]);

        $this->actingAs($usuarioB, 'api')
            ->getJson('/api/moodle/connections')
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertDontSee('docente.a');
    }

    public function test_las_rutas_de_conexion_exigen_autenticacion(): void
    {
        $this->postJson('/api/moodle/connections', [])->assertUnauthorized();
        $this->getJson('/api/moodle/connections')->assertUnauthorized();
    }

    public function test_lista_cursos_usando_la_identidad_moodle_validada(): void
    {
        Http::fake([
            'https://moodle.example.edu/webservice/rest/server.php' => Http::response([
                ['id' => 12, 'shortname' => 'MAT101', 'fullname' => 'Matemática I', 'visible' => 1],
            ]),
        ]);

        $usuario = MntUsuario::factory()->create();
        MntMoodleConexion::query()->create([
            'usuario_id' => $usuario->id,
            'instance_key' => 'principal',
            'moodle_user_id' => 41,
            'username' => 'docente.demo',
            'fullname' => 'Docente Demo',
            'token_encrypted' => 'token-privado',
            'status' => 'active',
            'last_validated_at' => now(),
        ]);

        $this->actingAs($usuario, 'api')
            ->getJson('/api/moodle/courses?instance_key=principal&userid=999')
            ->assertOk()
            ->assertJsonPath('data.0.id', 12)
            ->assertJsonPath('data.0.shortname', 'MAT101')
            ->assertDontSee('token-privado');

        Http::assertSent(fn ($request) =>
            $request['wsfunction'] === 'core_enrol_get_users_courses'
            && (int) $request['userid'] === 41
            && $request['wstoken'] === 'token-privado'
        );
    }

    public function test_no_consulta_cursos_con_la_conexion_de_otro_usuario(): void
    {
        Http::fake();
        $propietario = MntUsuario::factory()->create();
        $otroUsuario = MntUsuario::factory()->create();
        MntMoodleConexion::query()->create([
            'usuario_id' => $propietario->id,
            'instance_key' => 'principal',
            'moodle_user_id' => 41,
            'username' => 'docente.a',
            'fullname' => 'Docente A',
            'token_encrypted' => 'token-a',
            'status' => 'active',
            'last_validated_at' => now(),
        ]);

        $this->actingAs($otroUsuario, 'api')
            ->getJson('/api/moodle/courses?instance_key=principal')
            ->assertNotFound()
            ->assertJsonPath('codigo', 'MOODLE_CONEXION_NO_ENCONTRADA');

        Http::assertNothingSent();
    }

    public function test_revoca_la_conexion_y_elimina_el_token_activo(): void
    {
        $usuario = MntUsuario::factory()->create();
        $conexion = MntMoodleConexion::query()->create([
            'usuario_id' => $usuario->id,
            'instance_key' => 'principal',
            'moodle_user_id' => 41,
            'username' => 'docente.demo',
            'fullname' => 'Docente Demo',
            'token_encrypted' => 'token-privado',
            'status' => 'active',
            'last_validated_at' => now(),
        ]);

        $this->actingAs($usuario, 'api')
            ->deleteJson('/api/moodle/connections/principal')
            ->assertOk();

        $conexion->refresh();
        $this->assertSame('revoked', $conexion->status);
        $this->assertSame('', $conexion->token_encrypted);
    }

    public function test_no_puede_revocar_la_conexion_de_otro_usuario(): void
    {
        $propietario = MntUsuario::factory()->create();
        $otroUsuario = MntUsuario::factory()->create();
        MntMoodleConexion::query()->create([
            'usuario_id' => $propietario->id,
            'instance_key' => 'principal',
            'moodle_user_id' => 41,
            'username' => 'docente.a',
            'fullname' => 'Docente A',
            'token_encrypted' => 'token-a',
            'status' => 'active',
            'last_validated_at' => now(),
        ]);

        $this->actingAs($otroUsuario, 'api')
            ->deleteJson('/api/moodle/connections/principal')
            ->assertNotFound();

        $this->assertDatabaseHas('mnt_moodle_conexion', ['status' => 'active']);
    }

    public function test_expone_solo_las_claves_de_instancia_autorizadas(): void
    {
        config(['moodle.instances' => [
            'principal' => 'https://moodle.example.edu',
            'pruebas' => 'https://moodle-test.example.edu',
        ]]);
        $usuario = MntUsuario::factory()->create();

        $this->actingAs($usuario, 'api')
            ->getJson('/api/moodle/instances')
            ->assertOk()
            ->assertJsonPath('data.0.key', 'principal')
            ->assertJsonPath('data.1.key', 'pruebas')
            ->assertDontSee('moodle.example.edu');
    }

    public function test_devuelve_solo_categorias_visibles_a_la_conexion_personal(): void
    {
        Http::fake([
            'https://moodle.example.edu/webservice/rest/server.php' => Http::response([
                ['id' => 3, 'name' => 'Innovación', 'parent' => 0],
            ]),
        ]);
        $usuario = MntUsuario::factory()->create();
        MntMoodleConexion::query()->create([
            'usuario_id' => $usuario->id,
            'instance_key' => 'principal',
            'moodle_user_id' => 41,
            'username' => 'docente.demo',
            'fullname' => 'Docente Demo',
            'token_encrypted' => 'token-privado',
            'status' => 'active',
            'last_validated_at' => now(),
        ]);

        $this->actingAs($usuario, 'api')
            ->getJson('/api/moodle/categories?instance_key=principal')
            ->assertOk()
            ->assertJsonPath('data.0.id', 3)
            ->assertJsonPath('data.0.name', 'Innovación');

        Http::assertSent(fn ($request) =>
            $request['wsfunction'] === 'core_course_get_categories'
            && $request['wstoken'] === 'token-privado'
        );
    }
}
