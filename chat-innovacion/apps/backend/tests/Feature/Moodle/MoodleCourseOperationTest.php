<?php

namespace Tests\Feature\Moodle;

use App\Models\MntMoodleConexion;
use App\Models\MntUsuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MoodleCourseOperationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['moodle.instances' => ['principal' => 'https://moodle.example.edu']]);
    }

    public function test_course_creation_requires_preview_then_approval_and_is_idempotent(): void
    {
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
        Http::fake(['https://moodle.example.edu/webservice/rest/server.php' => function ($request) {
            if ($request['wsfunction'] === 'core_course_get_courses_by_field') {
                return Http::response(['courses' => [], 'warnings' => []]);
            }

            return Http::response([['id' => 101, 'shortname' => 'INNO101']]);
        }]);

        $preview = $this->actingAs($usuario, 'api')
            ->postJson('/api/moodle/course-operations', [
                'instance_key' => 'principal',
                'fullname' => 'Innovación 101',
                'shortname' => 'INNO101',
                'category_id' => 3,
                'summary' => 'Curso de prueba',
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.plan.shortname', 'INNO101');

        Http::assertNothingSent();

        $operationId = $preview->json('data.id');
        $aprobacion = $this->actingAs($usuario, 'api')
            ->postJson("/api/moodle/course-operations/{$operationId}/approve")
            ->assertOk()
            ->assertJsonPath('data.status', 'completed')
            ->assertJsonPath('data.result.id', 101);

        Http::assertSent(fn ($request) =>
            $request['wsfunction'] === 'core_course_get_courses_by_field'
            && $request['field'] === 'shortname'
            && $request['value'] === 'INNO101'
            && $request['wstoken'] === 'token-privado'
        );
        Http::assertSent(fn ($request) =>
            $request['wsfunction'] === 'core_course_create_courses'
            && $request['courses'][0]['shortname'] === 'INNO101'
            && $request['wstoken'] === 'token-privado'
        );

        $this->actingAs($usuario, 'api')
            ->postJson("/api/moodle/course-operations/{$operationId}/approve")
            ->assertOk()
            ->assertJsonPath('data.status', 'completed');

        $this->assertCount(2, Http::recorded());
        $this->assertStringNotContainsString('token-privado', $aprobacion->getContent());
    }

    public function test_no_se_puede_aprobar_una_operacion_de_otro_docente(): void
    {
        $propietario = MntUsuario::factory()->create();
        $otro = MntUsuario::factory()->create();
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
        Http::fake();

        $operacion = $this->actingAs($propietario, 'api')
            ->postJson('/api/moodle/course-operations', [
                'instance_key' => 'principal',
                'fullname' => 'Curso privado',
                'shortname' => 'PRIV101',
                'category_id' => 3,
            ])
            ->assertCreated();
        $id = $operacion->json('data.id');

        $this->actingAs($otro, 'api')
            ->postJson("/api/moodle/course-operations/{$id}/approve")
            ->assertNotFound();

        Http::assertNothingSent();
    }
}
