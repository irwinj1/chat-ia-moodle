<?php

namespace Tests\Feature\Agente;

use App\Integrations\Moodle\MoodleContrato;
use App\Integrations\ProxyIa\Dto\LlamadaHerramientaDto;
use App\Integrations\ProxyIa\Dto\RespuestaAgenteDto;
use App\Integrations\ProxyIa\Dto\UsoDto;
use App\Integrations\ProxyIa\ProxyIaContrato;
use App\Integrations\Sandbox\Dto\ResultadoSandboxDto;
use App\Integrations\Sandbox\SandboxContrato;
use App\Models\CtlAgente;
use App\Models\CtlGrupo;
use App\Models\CtlModeloIa;
use App\Models\MntMoodleConexion;
use App\Models\MntMoodleEvaluacion;
use App\Models\MntUsuario;
use App\Services\Moodle\MoodleGradeEvaluationService;
use App\Services\MotorAgente\CatalogoHerramientasService;
use Database\Seeders\CtlAgenteDocenteSeeder;
use Database\Seeders\CtlAgenteSeeder;
use Database\Seeders\CtlGrupoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class AgentesDocentesSeederTest extends TestCase
{
    use RefreshDatabase;

    private const SLUGS_ESPERADOS = [
        'coordinador-academico',
        'administrador-cursos-moodle',
        'disenador-contenidos-moodle',
        'creador-actividades-moodle',
        'planificador-didactico',
        'generador-material-didactico',
        'tutor-academico',
        'evaluador-tareas',
        'evaluador-programacion',
        'seguimiento-academico',
        'investigador-academico',
        'gestor-conocimiento-institucional',
    ];

    public function test_siembra_los_12_agentes_docentes_idempotentemente_con_herramientas_reales(): void
    {
        $this->seed(CtlAgenteSeeder::class);
        $this->seed(CtlGrupoSeeder::class);
        $this->seed(CtlAgenteDocenteSeeder::class);

        $catalogoSvc = app(CatalogoHerramientasService::class);
        $catalogo = $catalogoSvc->catalogo();

        $this->assertSame(15, CtlAgente::count());

        foreach (self::SLUGS_ESPERADOS as $slug) {
            $agente = CtlAgente::query()->where('external_id', $slug)->with('versionActiva')->first();

            $this->assertNotNull($agente, "Falta el agente docente {$slug}");
            $this->assertTrue($agente->activo);
            $this->assertNotSame('', trim($agente->prompt_sistema));
            $this->assertNotNull($agente->versionActiva);
            $this->assertSame(1, $agente->versionActiva->version);

            foreach ($agente->herramientas ?? [] as $herramienta) {
                $this->assertArrayHasKey($herramienta, $catalogo, "Herramienta inexistente {$herramienta} en {$slug}");
                $this->assertFalse($catalogoSvc->esProhibida($herramienta));
            }
        }

        // Re-ejecutar el seeder no duplica ni sobrescribe personalizaciones
        $coord = CtlAgente::query()->where('external_id', 'coordinador-academico')->firstOrFail();
        $coord->update(['descripcion' => 'Descripción personalizada por admin']);

        $this->seed(CtlAgenteDocenteSeeder::class);

        $this->assertSame(15, CtlAgente::count());
        $this->assertSame('Descripción personalizada por admin', $coord->fresh()->descripcion);
    }

    public function test_aisla_acceso_por_grupos_entre_docentes_y_estudiantes(): void
    {
        $this->seed(CtlGrupoSeeder::class);
        $this->seed(CtlAgenteDocenteSeeder::class);

        $grupoDocentes = CtlGrupo::where('slug', 'docentes')->firstOrFail();
        $grupoEstudiantes = CtlGrupo::where('slug', 'estudiantes')->firstOrFail();

        $docente = MntUsuario::factory()->create();
        $docente->grupos()->attach($grupoDocentes->id, ['asignado_en' => now()]);

        $estudiante = MntUsuario::factory()->create();
        $estudiante->grupos()->attach($grupoEstudiantes->id, ['asignado_en' => now()]);

        $modelo = CtlModeloIa::factory()->create(['activo' => true]);
        $docente->modelos()->attach($modelo->id, ['otorgado_en' => now()]);
        $estudiante->modelos()->attach($modelo->id, ['otorgado_en' => now()]);

        $resDocente = $this->actingAs($docente, 'api')->getJson('/api/agentes')->assertOk();
        $this->assertCount(12, $resDocente->json('data'));

        $resEstudiante = $this->actingAs($estudiante, 'api')->getJson('/api/agentes')->assertOk();
        $this->assertCount(1, $resEstudiante->json('data'));
        $this->assertSame('Tutor académico', $resEstudiante->json('data.0.nombre'));

        $evaluador = CtlAgente::where('external_id', 'evaluador-tareas')->firstOrFail();
        $this->actingAs($estudiante, 'api')->postJson('/api/ejecuciones-agente', [
            'agente_id' => $evaluador->id,
            'modelo_id' => $modelo->id,
            'mensaje'   => 'Evalúa entregas',
        ])->assertForbidden()->assertJsonPath('codigo', 'AGENTE_NO_AUTORIZADO');
    }

    public function test_evaluador_programacion_usa_solo_sandbox_y_bloquea_herramientas_prohibidas(): void
    {
        $this->seed(CtlGrupoSeeder::class);
        $this->seed(CtlAgenteDocenteSeeder::class);

        $grupoDocentes = CtlGrupo::where('slug', 'docentes')->firstOrFail();
        $docente = MntUsuario::factory()->create();
        $docente->grupos()->attach($grupoDocentes->id, ['asignado_en' => now()]);

        $modelo = CtlModeloIa::factory()->create(['clave_modelo' => 'openai/gpt-4o-mini', 'activo' => true]);
        $docente->modelos()->attach($modelo->id, ['otorgado_en' => now()]);

        $agente = CtlAgente::where('external_id', 'evaluador-programacion')->firstOrFail();

        $proxy = Mockery::mock(ProxyIaContrato::class);
        $proxy->expects('completarConHerramientas')->andReturn(new RespuestaAgenteDto(
            contenido: '',
            llamadas: [
                new LlamadaHerramientaDto('c1', 'shell_exec', ['cmd' => 'whoami']),
                new LlamadaHerramientaDto('c2', 'sandbox_ejecutar_python', ['codigo' => 'print(3*3)']),
            ],
            uso: new UsoDto(40, 15),
        ));
        $proxy->expects('completarConHerramientas')->andReturn(new RespuestaAgenteDto(
            contenido: 'Prueba ejecutada en sandbox: salida 9.',
            llamadas: [],
            uso: new UsoDto(60, 12),
        ));
        $this->app->instance(ProxyIaContrato::class, $proxy);

        $sandbox = Mockery::mock(SandboxContrato::class);
        $sandbox->expects('ejecutarPython')->with('print(3*3)', 10)
            ->andReturn(new ResultadoSandboxDto(0, "9\n", '', false, 15, false));
        $this->app->instance(SandboxContrato::class, $sandbox);

        $this->actingAs($docente, 'api')->postJson('/api/ejecuciones-agente', [
            'agente_id' => $agente->id,
            'modelo_id' => $modelo->id,
            'mensaje'   => 'Ejecuta el código del estudiante',
        ])->assertCreated()
            ->assertJsonPath('data.estado', 'completada')
            ->assertJsonPath('data.pasos.0.estado', 'bloqueada')
            ->assertJsonPath('data.pasos.0.codigo_error', 'HERRAMIENTA_PROHIBIDA')
            ->assertJsonPath('data.pasos.1.estado', 'ejecutada')
            ->assertJsonPath('data.pasos.1.tipo_herramienta', 'sandbox');
    }

    public function test_evaluacion_invalida_aprobacion_al_modificarse_y_no_expone_secretos(): void
    {
        config(['moodle.instances' => ['principal' => 'https://moodle.example.edu']]);

        $docenteA = MntUsuario::factory()->create();
        $docenteB = MntUsuario::factory()->create();
        $modelo = CtlModeloIa::factory()->create(['activo' => true]);

        MntMoodleConexion::create([
            'usuario_id'      => $docenteA->id,
            'instance_key'    => 'principal',
            'moodle_user_id'  => 99,
            'username'        => 'prof.a',
            'fullname'        => 'Profesor A',
            'token_encrypted' => 'SUPER_SECRET_MOODLE_TOKEN_987',
            'status'          => 'active',
        ]);

        $evaluacion = MntMoodleEvaluacion::create([
            'usuario_id'               => $docenteA->id,
            'instance_key'             => 'principal',
            'course_id'                => 10,
            'assignment_id'            => 20,
            'submission_id'            => 30,
            'attempt_number'           => 0,
            'submission_time_modified' => time(),
            'moodle_user_id'           => 501,
            'modelo_id'                => $modelo->id,
            'model_key'                => $modelo->clave_modelo,
            'rubric_version'           => hash('sha256', 'v1'),
            'rubric_snapshot'          => [['id' => 'c1', 'description' => 'Criterio 1', 'max_points' => 10]],
            'max_grade'                => 10,
            'grade_proposed'           => 8,
            'grade_final'              => 8,
            'feedback'                 => 'Buen trabajo',
            'status'                   => MntMoodleEvaluacion::STATUS_PENDING,
            'approved_by'              => $docenteA->id,
            'approved_at'              => now(),
            'idempotency_key'          => hash('sha256', 'eval-test-1'),
        ]);

        // Otro docente no puede acceder a la evaluación
        $this->actingAs($docenteB, 'api')->getJson("/api/moodle/grade-evaluations/{$evaluacion->id}")->assertNotFound();

        // Al modificar la evaluación se invalida la aprobación previa
        $actualizada = app(MoodleGradeEvaluationService::class)->actualizar($docenteA->id, $evaluacion->id, [
            'grade_final' => 9,
            'feedback'    => 'Ajustado tras revisión docente',
        ]);

        $this->assertSame(MntMoodleEvaluacion::STATUS_MODIFIED, $actualizada->status);
        $this->assertNull($actualizada->approved_by);
        $this->assertNull($actualizada->approved_at);

        // El token Moodle nunca aparece en respuestas de la API
        $res = $this->actingAs($docenteA, 'api')->getJson("/api/moodle/grade-evaluations/{$evaluacion->id}")->assertOk();
        $this->assertStringNotContainsString('SUPER_SECRET_MOODLE_TOKEN_987', $res->getContent());

        $moodle = Mockery::mock(MoodleContrato::class);
        $moodle->shouldNotReceive('publicarCalificacion');
        $this->app->instance(MoodleContrato::class, $moodle);
    }

    public function test_chat_con_agente_moodle_ejecuta_herramienta_moodle_get_courses_en_stream_sse(): void
    {
        config(['moodle.instances' => ['principal' => 'https://moodle.example.edu']]);
        $this->seed(CtlGrupoSeeder::class);
        $this->seed(CtlAgenteDocenteSeeder::class);

        $grupoDocentes = CtlGrupo::where('slug', 'docentes')->firstOrFail();
        $docente = MntUsuario::factory()->create();
        $docente->grupos()->attach($grupoDocentes->id, ['asignado_en' => now()]);

        $modelo = CtlModeloIa::factory()->create(['clave_modelo' => 'openai/gpt-4o-mini', 'activo' => true]);
        $docente->modelos()->attach($modelo->id, ['otorgado_en' => now()]);

        MntMoodleConexion::create([
            'usuario_id'      => $docente->id,
            'instance_key'    => 'principal',
            'moodle_user_id'  => 3,
            'username'        => 'teacher',
            'fullname'        => 'Terri Teacher',
            'token_encrypted' => 'tok-moodle-test',
            'status'          => 'active',
        ]);

        $agente = CtlAgente::where('external_id', 'administrador-cursos-moodle')->firstOrFail();

        $proxy = Mockery::mock(ProxyIaContrato::class);
        $proxy->expects('completarConHerramientas')->andReturn(new RespuestaAgenteDto(
            contenido: '',
            llamadas: [new LlamadaHerramientaDto('call_m1', 'moodle_get_courses', ['instance_key' => 'principal'])],
            uso: new UsoDto(80, 20),
        ));
        $proxy->expects('completarConHerramientas')->andReturn(new RespuestaAgenteDto(
            contenido: 'Tus cursos en Moodle son: My first course (ID 2) y My second course (ID 3).',
            llamadas: [],
            uso: new UsoDto(140, 25),
        ));
        $this->app->instance(ProxyIaContrato::class, $proxy);

        $moodle = Mockery::mock(MoodleContrato::class);
        $moodle->expects('obtenerCursosInscritos')
            ->with('https://moodle.example.edu', 'tok-moodle-test', 3)
            ->andReturn([
                ['id' => 2, 'shortname' => 'My first course', 'fullname' => 'My first course'],
                ['id' => 3, 'shortname' => 'My second course', 'fullname' => 'My second course'],
            ]);
        $this->app->instance(MoodleContrato::class, $moodle);

        $convId = $this->actingAs($docente, 'api')->postJson('/api/conversaciones', [
            'modelo_id' => $modelo->id,
            'agente_id' => $agente->id,
        ])->assertCreated()->json('data.id');

        $res = $this->actingAs($docente, 'api')->post("/api/conversaciones/{$convId}/mensajes", [
            'contenido' => 'Revisa mis cursos en Moodle',
        ]);

        $res->assertOk();
        $sse = $res->streamedContent();
        $this->assertStringContainsString('My first course', $sse);
        $this->assertStringContainsString('event: fin', $sse);
        $this->assertStringNotContainsString('tok-moodle-test', $sse);
    }
}
