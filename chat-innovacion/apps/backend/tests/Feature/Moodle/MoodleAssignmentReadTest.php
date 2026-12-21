<?php

namespace Tests\Feature\Moodle;

use App\Models\MntMoodleConexion;
use App\Models\MntUsuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MoodleAssignmentReadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['moodle.instances' => ['principal' => 'https://moodle.example.edu']]);
    }

    private function conectar(MntUsuario $usuario): void
    {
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
    }

    public function test_lista_asignaciones_del_curso_con_la_identidad_moodle_del_docente(): void
    {
        $usuario = MntUsuario::factory()->create();
        $this->conectar($usuario);
        Http::fake([
            'https://moodle.example.edu/webservice/rest/server.php' => Http::response([
                'courses' => [[
                    'id' => 9,
                    'assignments' => [
                        ['id' => 25, 'name' => 'Ensayo', 'course' => 9, 'duedate' => 1900000000],
                    ],
                ]],
                'warnings' => [],
            ]),
        ]);

        $this->actingAs($usuario, 'api')
            ->getJson('/api/moodle/assignments?instance_key=principal&course_id=9')
            ->assertOk()
            ->assertJsonPath('data.0.id', 25)
            ->assertJsonPath('data.0.course_id', 9)
            ->assertJsonPath('data.0.name', 'Ensayo')
            ->assertDontSee('token-privado');

        Http::assertSent(fn ($request) =>
            $request['wsfunction'] === 'mod_assign_get_assignments'
            && $request['courseids'][0] === 9
            && $request['wstoken'] === 'token-privado'
        );
    }

    public function test_no_consulta_entregas_si_la_asignacion_no_pertenece_al_curso(): void
    {
        $usuario = MntUsuario::factory()->create();
        $this->conectar($usuario);
        Http::fake(['https://moodle.example.edu/webservice/rest/server.php' => Http::response([
            'courses' => [[
                'id' => 9,
                'assignments' => [['id' => 26, 'name' => 'Otra tarea']],
            ]],
        ])]);

        $this->actingAs($usuario, 'api')
            ->getJson('/api/moodle/assignments/25/submissions?instance_key=principal&course_id=9')
            ->assertNotFound()
            ->assertJsonPath('codigo', 'MOODLE_ASIGNACION_NO_ENCONTRADA');

        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request['wsfunction'] === 'mod_assign_get_assignments');
    }

    public function test_devuelve_entregas_con_texto_normalizado_y_sin_nombres_de_archivo(): void
    {
        $usuario = MntUsuario::factory()->create();
        $this->conectar($usuario);
        Http::fake(['https://moodle.example.edu/webservice/rest/server.php' => function ($request) {
            if ($request['wsfunction'] === 'mod_assign_get_assignments') {
                return Http::response(['courses' => [[
                    'id' => 9,
                    'assignments' => [['id' => 25, 'name' => 'Ensayo', 'course' => 9]],
                ]]]);
            }

            return Http::response(['assignments' => [[
                'assignmentid' => 25,
                'submissions' => [
                    [
                        'id' => 701,
                        'userid' => 51,
                        'attemptnumber' => 0,
                        'status' => 'submitted',
                        'gradingstatus' => 'notgraded',
                        'timemodified' => 1900000000,
                        'plugins' => [[
                            'type' => 'onlinetext',
                            'editorfields' => [['name' => 'onlinetext', 'text' => '<p>Respuesta en línea</p>']],
                        ]],
                    ],
                    [
                        'id' => 702,
                        'userid' => 52,
                        'attemptnumber' => 0,
                        'status' => 'submitted',
                        'gradingstatus' => 'notgraded',
                        'timemodified' => 1900000001,
                        'plugins' => [[
                            'type' => 'file',
                            'fileareas' => [['files' => [['filename' => 'privado.pdf']]]],
                        ]],
                    ],
                ],
            ]]]);
        }]);

        $this->actingAs($usuario, 'api')
            ->getJson('/api/moodle/assignments/25/submissions?instance_key=principal&course_id=9')
            ->assertOk()
            ->assertJsonPath('data.0.submission_id', 701)
            ->assertJsonPath('data.0.online_text', 'Respuesta en línea')
            ->assertJsonPath('data.0.has_files', false)
            ->assertJsonPath('data.1.online_text', null)
            ->assertJsonPath('data.1.has_files', true)
            ->assertDontSee('privado.pdf')
            ->assertDontSee('token-privado');

        Http::assertSentCount(2);
        Http::assertSent(fn ($request) =>
            $request['wsfunction'] === 'mod_assign_get_submissions'
            && $request['assignmentids'][0] === 25
            && $request['wstoken'] === 'token-privado'
        );
    }
}
