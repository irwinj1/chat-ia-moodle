<?php

namespace Tests\Feature\Moodle;

use App\Models\CtlModeloIa;
use App\Models\MntMoodleConexion;
use App\Models\MntMoodleEvaluacion;
use App\Models\MntUsuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MoodleGradeEvaluationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'moodle.instances' => ['principal' => 'https://moodle.example.edu'],
            'services.proxy_ia.base_url' => 'https://litellm.example/v1',
            'services.proxy_ia.api_key' => 'sk-catalog-test',
            'services.proxy_ia.require_user_virtual_key' => true,
        ]);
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

    public function test_crea_propuesta_pendiente_con_rubrica_y_evidencia_verificable(): void
    {
        $usuario = MntUsuario::factory()->create();
        $usuario->litellm_virtual_key = 'sk-docente-personal';
        $usuario->save();
        $this->conectar($usuario);
        $modelo = CtlModeloIa::factory()->create(['clave_modelo' => 'ollama/qwen3:8b']);
        $usuario->modelos()->attach($modelo->id, ['otorgado_en' => now()]);
        $respuestaModelo = json_encode([
            'criteria' => [[
                'id' => 'evidencia',
                'score' => 4,
                'evidence_quote' => 'La energía solar reduce emisiones.',
                'comment' => 'La entrega explica el efecto ambiental.',
            ]],
            'feedback' => 'Buen análisis; agrega una fuente cuantitativa.',
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        Http::fake(function (Request $request) use ($respuestaModelo) {
            if (str_contains($request->url(), 'litellm.example')) {
                return Http::response(
                    'data: ' . json_encode(['choices' => [['delta' => ['content' => $respuestaModelo]]]], JSON_UNESCAPED_UNICODE) . "\n\ndata: [DONE]\n\n",
                    200,
                    ['Content-Type' => 'text/event-stream', 'x-litellm-call-id' => 'litellm-call-17'],
                );
            }

            if ($request['wsfunction'] === 'mod_assign_get_assignments') {
                return Http::response(['courses' => [[
                    'id' => 9,
                    'assignments' => [[
                        'id' => 25,
                        'name' => 'Ensayo de energía',
                        'intro' => '<p>Analiza el impacto ambiental.</p>',
                        'grade' => 10,
                    ]],
                ]]]);
            }

            if ($request['wsfunction'] === 'mod_assign_get_submissions') {
                return Http::response(['assignments' => [[
                    'assignmentid' => 25,
                    'submissions' => [[
                        'id' => 701,
                        'userid' => 51,
                        'attemptnumber' => 0,
                        'status' => 'submitted',
                        'gradingstatus' => 'notgraded',
                        'timemodified' => 1900000000,
                        'plugins' => [[
                            'type' => 'onlinetext',
                            'editorfields' => [['name' => 'onlinetext', 'text' => '<p>La energía solar reduce emisiones.</p>']],
                        ]],
                    ]],
                ]]]);
            }

            return Http::response(['errorcode' => 'unknownfunction'], 200);
        });

        $this->actingAs($usuario, 'api')
            ->postJson('/api/moodle/grade-evaluations', [
                'instance_key' => 'principal',
                'course_id' => 9,
                'assignment_id' => 25,
                'submission_id' => 701,
                'model_id' => $modelo->id,
                'criteria' => [[
                    'id' => 'evidencia',
                    'description' => 'Explica un beneficio ambiental con evidencia.',
                    'max_points' => 10,
                ]],
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.grade_proposed', 4)
            ->assertJsonPath('data.criteria_results.0.evidence_quote', 'La energía solar reduce emisiones.')
            ->assertJsonPath('data.model', 'ollama/qwen3:8b');

        Http::assertSent(fn (Request $request) =>
            str_contains($request->url(), 'litellm.example')
            && $request->hasHeader('Authorization', 'Bearer sk-docente-personal')
        );
        Http::assertNotSent(fn (Request $request) => ($request['wsfunction'] ?? null) === 'mod_assign_save_grade');
    }

    public function test_docente_puede_modificar_la_propuesta_sin_publicarla(): void
    {
        $usuario = MntUsuario::factory()->create();
        $evaluacion = MntMoodleEvaluacion::query()->create([
            'usuario_id' => $usuario->id,
            'instance_key' => 'principal',
            'course_id' => 9,
            'assignment_id' => 25,
            'submission_id' => 701,
            'moodle_user_id' => 51,
            'attempt_number' => 0,
            'submission_time_modified' => 1900000000,
            'model_key' => 'ollama/qwen3:8b',
            'rubric_version' => str_repeat('a', 64),
            'rubric_snapshot' => [['id' => 'evidencia', 'description' => 'Evidencia', 'max_points' => 10]],
            'criteria_results' => [['id' => 'evidencia', 'score' => 4, 'evidence_quote' => 'cita', 'comment' => 'nota']],
            'grade_proposed' => 4,
            'max_grade' => 10,
            'feedback' => 'Propuesta IA',
            'status' => 'pending',
            'idempotency_key' => str_repeat('c', 64),
        ]);
        Http::fake();

        $this->actingAs($usuario, 'api')
            ->patchJson("/api/moodle/grade-evaluations/{$evaluacion->id}/review", [
                'grade_final' => 6.5,
                'feedback' => 'Comentario revisado por el docente.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'modified')
            ->assertJsonPath('data.grade_final', 6.5)
            ->assertJsonPath('data.feedback', 'Comentario revisado por el docente.');

        Http::assertNothingSent();
    }

    public function test_publicar_evaluacion_exige_confirmacion_y_revalida_la_entrega(): void
    {
        $usuario = MntUsuario::factory()->create();
        $this->conectar($usuario);
        $evaluacion = MntMoodleEvaluacion::query()->create([
            'usuario_id' => $usuario->id,
            'instance_key' => 'principal',
            'course_id' => 9,
            'assignment_id' => 25,
            'submission_id' => 701,
            'moodle_user_id' => 51,
            'attempt_number' => 0,
            'submission_time_modified' => 1900000000,
            'model_key' => 'ollama/qwen3:8b',
            'rubric_version' => str_repeat('a', 64),
            'rubric_snapshot' => [['id' => 'evidencia', 'description' => 'Evidencia', 'max_points' => 10]],
            'criteria_results' => [['id' => 'evidencia', 'score' => 4, 'evidence_quote' => 'La energía solar reduce emisiones.', 'comment' => 'Correcto']],
            'grade_proposed' => 4,
            'max_grade' => 10,
            'feedback' => 'Amplía el análisis.',
            'status' => 'pending',
            'idempotency_key' => str_repeat('b', 64),
        ]);
        Http::fake(['https://moodle.example.edu/webservice/rest/server.php' => function ($request) {
            if ($request['wsfunction'] === 'mod_assign_get_assignments') {
                return Http::response(['courses' => [[
                    'id' => 9,
                    'assignments' => [['id' => 25, 'name' => 'Ensayo', 'grade' => 10]],
                ]]]);
            }

            if ($request['wsfunction'] === 'mod_assign_get_submissions') {
                return Http::response(['assignments' => [[
                    'assignmentid' => 25,
                    'submissions' => [[
                        'id' => 701,
                        'userid' => 51,
                        'attemptnumber' => 0,
                        'status' => 'submitted',
                        'timemodified' => 1900000000,
                        'plugins' => [],
                    ]],
                ]]]);
            }

            return Http::response(null);
        }]);

        $this->actingAs($usuario, 'api')
            ->postJson("/api/moodle/grade-evaluations/{$evaluacion->id}/approve")
            ->assertOk()
            ->assertJsonPath('data.status', 'published')
            ->assertJsonPath('data.grade_final', 4);

        Http::assertSent(fn (Request $request) =>
            $request['wsfunction'] === 'mod_assign_save_grade'
            && (int) $request['assignmentid'] === 25
            && (int) $request['userid'] === 51
            && (float) $request['grade'] === 4.0
            && (int) $request['attemptnumber'] === 0
            && $request['workflowstate'] === 'released'
            && $request['applytoall'] === false
            && $request['wstoken'] === 'token-privado'
        );
    }
}

