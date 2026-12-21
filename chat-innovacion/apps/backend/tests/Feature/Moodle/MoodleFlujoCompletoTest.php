<?php

namespace Tests\Feature\Moodle;

use App\Integrations\Moodle\MoodleContrato;
use App\Models\MntMoodleConexion;
use App\Models\MntMoodleEvaluacion;
use App\Models\MntMoodleOperacion;
use App\Models\MntUsuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class MoodleFlujoCompletoTest extends TestCase
{
    use RefreshDatabase;

    public function test_edicion_docente_invalida_aprobacion_y_permite_rechazo_y_listado(): void
    {
        $docenteA = MntUsuario::factory()->create();
        $docenteB = MntUsuario::factory()->create();

        $eval = MntMoodleEvaluacion::create([
            'usuario_id'               => $docenteA->id,
            'instance_key'             => 'principal',
            'course_id'                => 10,
            'assignment_id'            => 20,
            'submission_id'            => 30,
            'moodle_user_id'           => 99,
            'attempt_number'           => 0,
            'submission_time_modified' => 1700000000,
            'model_key'                => 'openai/gpt-4o-mini',
            'rubric_version'           => 'v1',
            'rubric_snapshot'          => [['id' => 'c1', 'description' => 'Claridad', 'max_points' => 10]],
            'criteria_results'         => [['id' => 'c1', 'score' => 8, 'evidence_quote' => 'texto', 'comment' => 'Bien']],
            'grade_proposed'           => 8.0,
            'max_grade'                => 10.0,
            'feedback'                 => 'Propuesta inicial',
            'status'                   => MntMoodleEvaluacion::STATUS_PENDING,
            'approved_by'              => $docenteA->id,
            'approved_at'              => now(),
            'idempotency_key'          => str_repeat('a', 64),
        ]);

        // Docente B no puede ver, editar ni rechazar evaluación de Docente A
        $this->actingAs($docenteB, 'api')->getJson('/api/moodle/grade-evaluations')->assertOk()->assertJsonCount(0, 'data');
        $this->actingAs($docenteB, 'api')->getJson("/api/moodle/grade-evaluations/{$eval->id}")->assertNotFound();
        $this->actingAs($docenteB, 'api')->patchJson("/api/moodle/grade-evaluations/{$eval->id}", ['grade_final' => 9])->assertNotFound();

        // Nota fuera de rango rechazada con 422
        $this->actingAs($docenteA, 'api')
            ->patchJson("/api/moodle/grade-evaluations/{$eval->id}", ['grade_final' => 15])
            ->assertStatus(422)
            ->assertJsonPath('codigo', 'MOODLE_NOTA_FUERA_DE_RANGO');

        // Edición docente cambia estado a modified e invalida approved_by/approved_at
        $edit = $this->actingAs($docenteA, 'api')
            ->patchJson("/api/moodle/grade-evaluations/{$eval->id}", [
                'grade_final' => 9.5,
                'feedback'    => 'Excelente argumentación tras revisión docente.',
            ]);
        $edit->assertOk()
            ->assertJsonPath('data.status', MntMoodleEvaluacion::STATUS_MODIFIED)
            ->assertJsonPath('data.grade_final', 9.5);

        $eval->refresh();
        $this->assertNull($eval->approved_by);
        $this->assertNull($eval->approved_at);

        // Rechazo explícito
        $this->actingAs($docenteA, 'api')
            ->postJson("/api/moodle/grade-evaluations/{$eval->id}/reject")
            ->assertOk()
            ->assertJsonPath('data.status', MntMoodleEvaluacion::STATUS_REJECTED);
    }

    public function test_contenidos_de_curso_y_rechazo_de_operacion_moodle(): void
    {
        config(['moodle.instances' => ['principal' => 'https://moodle.example.edu']]);
        $docenteA = MntUsuario::factory()->create();

        MntMoodleConexion::create([
            'usuario_id'      => $docenteA->id,
            'instance_key'    => 'principal',
            'moodle_user_id'  => 12,
            'username'        => 'doc12',
            'fullname'        => 'Docente 12',
            'token_encrypted' => 'tok-12',
            'status'          => 'active',
        ]);

        $moodle = Mockery::mock(MoodleContrato::class);
        $moodle->expects('obtenerContenidosCurso')
            ->andReturn([['id' => 1, 'name' => 'Unidad 1', 'modules' => []]]);
        $this->app->instance(MoodleContrato::class, $moodle);

        $this->actingAs($docenteA, 'api')
            ->getJson('/api/moodle/courses/42/contents?instance_key=principal')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Unidad 1');

        $op = MntMoodleOperacion::create([
            'usuario_id'      => $docenteA->id,
            'instance_key'    => 'principal',
            'operation_type'  => 'create_course',
            'idempotency_key' => str_repeat('b', 64),
            'payload'         => ['fullname' => 'Curso B', 'shortname' => 'CB1', 'categoryid' => 1, 'summary' => '', 'format' => 'topics', 'visible' => true],
            'status'          => MntMoodleOperacion::STATUS_PENDING,
        ]);

        $this->actingAs($docenteA, 'api')->getJson('/api/moodle/course-operations')->assertOk()->assertJsonCount(1, 'data');
        $this->actingAs($docenteA, 'api')->postJson("/api/moodle/course-operations/{$op->id}/reject")->assertOk()->assertJsonPath('data.status', 'rejected');
    }
}
