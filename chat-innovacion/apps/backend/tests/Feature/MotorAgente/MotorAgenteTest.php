<?php

namespace Tests\Feature\MotorAgente;

use App\Integrations\BusquedaWeb\BusquedaWebContrato;
use App\Integrations\BusquedaWeb\Dto\ResultadoBusquedaWebDto;
use App\Integrations\Moodle\MoodleContrato;
use App\Integrations\ProxyIa\Dto\LlamadaHerramientaDto;
use App\Integrations\ProxyIa\Dto\RespuestaAgenteDto;
use App\Integrations\ProxyIa\Dto\UsoDto;
use App\Integrations\ProxyIa\ProxyIaContrato;
use App\Integrations\Sandbox\Dto\ResultadoSandboxDto;
use App\Integrations\Sandbox\SandboxContrato;
use App\Models\CtlAgente;
use App\Models\CtlAgenteVersion;
use App\Models\CtlModeloIa;
use App\Models\MntEjecucionAgente;
use App\Models\MntMoodleConexion;
use App\Models\MntUsuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Mockery;
use Tests\TestCase;

class MotorAgenteTest extends TestCase
{
    use RefreshDatabase;

    private function crearEntorno(array $herramientas = []): array
    {
        $docenteA = MntUsuario::factory()->create();
        $docenteB = MntUsuario::factory()->create();
        $modelo = CtlModeloIa::create([
            'clave_modelo' => 'openai/gpt-4o-mini', 'nombre' => 'GPT-4o mini', 'ventana_contexto' => 16000, 'activo' => true,
        ]);
        $docenteA->modelos()->sync([$modelo->id]);
        $docenteB->modelos()->sync([$modelo->id]);

        $agente = CtlAgente::create([
            'nombre' => 'Asistente Moodle', 'descripcion' => 'Agente de prueba', 'prompt_sistema' => 'Eres un asistente educativo.',
            'modelo_id' => $modelo->id, 'temperatura' => 0.2, 'herramientas' => $herramientas, 'activo' => true,
        ]);

        CtlAgenteVersion::create([
            'agente_id' => $agente->id, 'version' => 1, 'nombre' => $agente->nombre, 'descripcion' => $agente->descripcion,
            'prompt_sistema' => $agente->prompt_sistema, 'modelo_id' => $modelo->id, 'temperatura' => 0.2,
            'herramientas' => $herramientas, 'archivos' => [], 'publicado_at' => now(),
        ]);

        return [$docenteA, $docenteB, $modelo, $agente];
    }

    public function test_lista_catalogo_de_herramientas_tipadas(): void
    {
        [$docenteA] = $this->crearEntorno();
        $res = $this->actingAs($docenteA, 'api')->getJson('/api/herramientas');
        $res->assertOk();
        $nombres = array_column($res->json('data'), 'nombre');
        $this->assertContains('moodle_get_courses', $nombres);
        $this->assertContains('moodle_create_course', $nombres);
        $this->assertContains('sandbox_ejecutar_python', $nombres);
        $this->assertContains('web_search', $nombres);
    }

    public function test_ejecuta_herramienta_web_search_como_lectura_en_motor_de_agentes(): void
    {
        [$docenteA, , $modelo, $agente] = $this->crearEntorno(['web_search']);

        $proxy = Mockery::mock(ProxyIaContrato::class);
        $proxy->expects('completarConHerramientas')->andReturn(new RespuestaAgenteDto(
            contenido: '',
            llamadas: [new LlamadaHerramientaDto('call_web', 'web_search', ['query' => 'ultima version laravel'])],
            uso: new UsoDto(60, 20),
        ));
        $proxy->expects('completarConHerramientas')->andReturn(new RespuestaAgenteDto(
            contenido: 'Según la búsqueda, la última versión es Laravel 13.',
            llamadas: [],
            uso: new UsoDto(90, 15),
        ));
        $this->app->instance(ProxyIaContrato::class, $proxy);

        $buscador = Mockery::mock(BusquedaWebContrato::class);
        $buscador->expects('buscar')->with('ultima version laravel', 5)->andReturn([
            new ResultadoBusquedaWebDto('Laravel 13', 'https://laravel.com/docs/13.x', 'Lanzamiento estable Laravel 13.'),
        ]);
        $this->app->instance(BusquedaWebContrato::class, $buscador);

        $this->actingAs($docenteA, 'api')->postJson('/api/ejecuciones-agente', [
            'agente_id' => $agente->id, 'modelo_id' => $modelo->id, 'mensaje' => '¿Cuál es la última versión de Laravel?',
        ])->assertCreated()
            ->assertJsonPath('data.estado', 'completada')
            ->assertJsonPath('data.pasos.0.herramienta_nombre', 'web_search')
            ->assertJsonPath('data.pasos.0.estado', 'ejecutada')
            ->assertJsonPath('data.pasos.0.resultado.resultados.0.url', 'https://laravel.com/docs/13.x');
    }

    public function test_bloquea_herramientas_no_autorizadas_y_prohibidas_con_auditoria(): void
    {
        [$docenteA, , $modelo, $agente] = $this->crearEntorno(['memoria_buscar']);

        $proxy = Mockery::mock(ProxyIaContrato::class);
        $proxy->expects('completarConHerramientas')->andReturn(new RespuestaAgenteDto(
            contenido: '',
            llamadas: [
                new LlamadaHerramientaDto('call_1', 'shell_exec', ['cmd' => 'rm -rf /']),
                new LlamadaHerramientaDto('call_2', 'moodle_get_courses', ['instance_key' => 'principal']),
            ],
            uso: new UsoDto(100, 30),
        ));
        $proxy->expects('completarConHerramientas')->andReturn(new RespuestaAgenteDto(
            contenido: 'No tengo permisos para esas herramientas.', llamadas: [], uso: new UsoDto(120, 20),
        ));
        $this->app->instance(ProxyIaContrato::class, $proxy);

        $res = $this->actingAs($docenteA, 'api')->postJson('/api/ejecuciones-agente', [
            'agente_id' => $agente->id, 'modelo_id' => $modelo->id, 'mensaje' => 'Ejecuta shell_exec y lista cursos',
        ]);

        $res->assertCreated()
            ->assertJsonPath('data.estado', 'completada')
            ->assertJsonPath('data.pasos.0.estado', 'bloqueada')
            ->assertJsonPath('data.pasos.0.codigo_error', 'HERRAMIENTA_PROHIBIDA')
            ->assertJsonPath('data.pasos.1.estado', 'bloqueada')
            ->assertJsonPath('data.pasos.1.codigo_error', 'HERRAMIENTA_NO_AUTORIZADA');

        $this->assertDatabaseHas('mnt_evento_auditoria', [
            'usuario_id' => $docenteA->id, 'accion' => 'agente.herramienta.bloqueada',
        ]);
    }

    public function test_pausa_escritura_tipo_b_y_ejecuta_solo_tras_aprobacion_y_aisla_docentes(): void
    {
        config(['moodle.instances' => ['principal' => 'https://moodle.example.edu']]);
        [$docenteA, $docenteB, $modelo, $agente] = $this->crearEntorno(['moodle_create_course']);

        MntMoodleConexion::create([
            'usuario_id' => $docenteA->id, 'instance_key' => 'principal', 'moodle_user_id' => 77,
            'username' => 'docente_a', 'fullname' => 'Docente A', 'token_encrypted' => 'tok-secreto-a', 'status' => 'active',
        ]);

        $proxy = Mockery::mock(ProxyIaContrato::class);
        $proxy->expects('completarConHerramientas')->andReturn(new RespuestaAgenteDto(
            contenido: '',
            llamadas: [new LlamadaHerramientaDto('call_create', 'moodle_create_course', [
                'instance_key' => 'principal', 'fullname' => 'Física I', 'shortname' => 'FIS101', 'category_id' => 3,
            ])],
            uso: new UsoDto(90, 25),
        ));
        $proxy->expects('completarConHerramientas')->andReturn(new RespuestaAgenteDto(
            contenido: 'Curso FIS101 creado correctamente.', llamadas: [], uso: new UsoDto(110, 15),
        ));
        $this->app->instance(ProxyIaContrato::class, $proxy);

        $moodle = Mockery::mock(MoodleContrato::class);
        $moodle->expects('buscarCursosPorCampo')->andReturn([]);
        $moodle->expects('crearCurso')->andReturn(['id' => 501, 'shortname' => 'FIS101', 'fullname' => 'Física I', 'categoryid' => 3]);
        $this->app->instance(MoodleContrato::class, $moodle);

        $res = $this->actingAs($docenteA, 'api')->postJson('/api/ejecuciones-agente', [
            'agente_id' => $agente->id, 'modelo_id' => $modelo->id, 'mensaje' => 'Crea el curso Física I',
        ]);

        $res->assertCreated()->assertJsonPath('data.estado', 'esperando_aprobacion');
        $ejecucionId = $res->json('data.id');
        $aprobacionId = $res->json('data.aprobaciones.0.id');

        $this->actingAs($docenteB, 'api')->getJson("/api/ejecuciones-agente/{$ejecucionId}")->assertNotFound();
        $this->actingAs($docenteB, 'api')->postJson("/api/aprobaciones/{$aprobacionId}/aprobar")->assertNotFound();

        $this->actingAs($docenteA, 'api')->postJson("/api/aprobaciones/{$aprobacionId}/aprobar")->assertOk()->assertJsonPath('data.estado', 'ejecutada');
        $this->actingAs($docenteA, 'api')->getJson("/api/ejecuciones-agente/{$ejecucionId}")
            ->assertOk()
            ->assertJsonPath('data.estado', 'completada')
            ->assertJsonPath('data.respuesta_final', 'Curso FIS101 creado correctamente.');
    }

    public function test_ejecuta_herramienta_tipo_c_en_sandbox_aislado(): void
    {
        [$docenteA, , $modelo, $agente] = $this->crearEntorno(['sandbox_ejecutar_python']);

        $proxy = Mockery::mock(ProxyIaContrato::class);
        $proxy->expects('completarConHerramientas')->andReturn(new RespuestaAgenteDto(
            contenido: '', llamadas: [new LlamadaHerramientaDto('call_sbx', 'sandbox_ejecutar_python', ['codigo' => 'print(2+2)'])], uso: new UsoDto(50, 20),
        ));
        $proxy->expects('completarConHerramientas')->andReturn(new RespuestaAgenteDto(contenido: 'El resultado es 4.', llamadas: [], uso: new UsoDto(70, 10)));
        $this->app->instance(ProxyIaContrato::class, $proxy);

        $sandbox = Mockery::mock(SandboxContrato::class);
        $sandbox->expects('ejecutarPython')->andReturn(new ResultadoSandboxDto(0, "4\n", '', false, 18, false));
        $this->app->instance(SandboxContrato::class, $sandbox);

        $this->actingAs($docenteA, 'api')->postJson('/api/ejecuciones-agente', [
            'agente_id' => $agente->id, 'modelo_id' => $modelo->id, 'mensaje' => 'Calcula 2+2 en python',
        ])->assertCreated()
            ->assertJsonPath('data.estado', 'completada')
            ->assertJsonPath('data.pasos.0.tipo_herramienta', 'sandbox')
            ->assertJsonPath('data.pasos.0.resultado.stdout', "4\n");
    }

    public function test_cancela_ejecucion_y_controla_concurrencia_ollama(): void
    {
        config(['services.proxy_ia.ollama_max_concurrency' => 1]);
        [$docenteA, , $modelo, $agente] = $this->crearEntorno(['moodle_create_course']);

        $proxy = Mockery::mock(ProxyIaContrato::class);
        $proxy->expects('completarConHerramientas')->andReturn(new RespuestaAgenteDto(
            contenido: '', llamadas: [new LlamadaHerramientaDto('call_c', 'moodle_create_course', ['instance_key' => 'principal', 'fullname' => 'X', 'shortname' => 'X1', 'category_id' => 1])],
        ));
        $this->app->instance(ProxyIaContrato::class, $proxy);

        $res = $this->actingAs($docenteA, 'api')->postJson('/api/ejecuciones-agente', [
            'agente_id' => $agente->id, 'modelo_id' => $modelo->id, 'mensaje' => 'Crea X',
        ]);
        $ejecucionId = $res->json('data.id');

        $this->actingAs($docenteA, 'api')->postJson("/api/ejecuciones-agente/{$ejecucionId}/cancelar")
            ->assertOk()->assertJsonPath('data.estado', MntEjecucionAgente::ESTADO_CANCELADA);

        $modelo->update(['clave_modelo' => 'ollama/llama3.1:8b']);
        $lock = Cache::lock('ollama_concurrency_slot_1', 60);
        $this->assertTrue($lock->get());
        try {
            $this->actingAs($docenteA, 'api')->postJson('/api/ejecuciones-agente', [
                'agente_id' => $agente->id, 'modelo_id' => $modelo->id, 'mensaje' => 'Hola',
            ])->assertStatus(503)->assertJsonPath('codigo', 'OLLAMA_CONCURRENCIA_MAXIMA');
        } finally {
            $lock->release();
        }
    }

    public function test_corta_bucle_de_reintentos_cuando_moodle_rechaza_token_y_responde_al_usuario(): void
    {
        config(['moodle.instances' => ['principal' => 'https://moodle.example.edu']]);
        [$docenteA, , $modelo, $agente] = $this->crearEntorno(['moodle_get_courses']);

        MntMoodleConexion::create([
            'usuario_id'      => $docenteA->id,
            'instance_key'    => 'principal',
            'moodle_user_id'  => 3,
            'username'        => 'teacher',
            'fullname'        => 'Terri Teacher',
            'token_encrypted' => 'tok-caducado',
            'status'          => 'active',
        ]);

        $proxy = Mockery::mock(ProxyIaContrato::class);
        // Iteración 1: solicita moodle_get_courses con tools habilitados
        $proxy->expects('completarConHerramientas')
            ->withArgs(fn ($m, $msgs, $tools) => count($tools) === 1)
            ->andReturn(new RespuestaAgenteDto(
                contenido: '',
                llamadas: [new LlamadaHerramientaDto('call_1', 'moodle_get_courses', ['instance_key' => 'principal'])],
                uso: new UsoDto(40, 15),
            ));
        // Iteración 2: al fallar por MOODLE_TOKEN_INVALIDO, el motor desactiva tools ([]) para evitar bucle infinito
        $proxy->expects('completarConHerramientas')
            ->withArgs(fn ($m, $msgs, $tools) => $tools === [])
            ->andReturn(new RespuestaAgenteDto(
                contenido: 'El servidor Moodle indicó que tu token ya no es válido. Actualízalo en «Conectar Moodle».',
                llamadas: [],
                uso: new UsoDto(70, 20),
            ));
        $this->app->instance(ProxyIaContrato::class, $proxy);

        $moodle = Mockery::mock(MoodleContrato::class);
        $moodle->expects('obtenerCursosInscritos')
            ->andThrow(new \App\Exceptions\ApiException('El token de Moodle no es válido', 422, 'MOODLE_TOKEN_INVALIDO'));
        $this->app->instance(MoodleContrato::class, $moodle);

        $this->actingAs($docenteA, 'api')->postJson('/api/ejecuciones-agente', [
            'agente_id' => $agente->id,
            'modelo_id' => $modelo->id,
            'mensaje'   => 'Lista mis cursos',
        ])->assertCreated()
            ->assertJsonPath('data.estado', 'completada')
            ->assertJsonPath('data.iteraciones', 2)
            ->assertJsonPath('data.llamadas_herramienta', 1)
            ->assertJsonPath('data.pasos.0.codigo_error', 'MOODLE_TOKEN_INVALIDO');
    }

    public function test_pausa_y_ejecuta_escritura_de_etiqueta_en_moodle_tras_aprobacion_docente(): void
    {
        config(['moodle.instances' => ['principal' => 'https://moodle.example.edu']]);
        [$docenteA, , $modelo, $agente] = $this->crearEntorno(['moodle_add_label']);

        MntMoodleConexion::create([
            'usuario_id'      => $docenteA->id,
            'instance_key'    => 'principal',
            'moodle_user_id'  => 3,
            'username'        => 'teacher',
            'fullname'        => 'Terri Teacher',
            'token_encrypted' => 'tok-docente',
            'status'          => 'active',
        ]);

        $proxy = Mockery::mock(ProxyIaContrato::class);
        $proxy->expects('completarConHerramientas')->andReturn(new RespuestaAgenteDto(
            contenido: '',
            llamadas: [new LlamadaHerramientaDto('call_lbl', 'moodle_add_label', [
                'instance_key' => 'principal', 'course_id' => 2, 'section_num' => 1, 'intro' => '<p>Semana 1: Bienvenida</p>',
            ])],
            uso: new UsoDto(50, 20),
        ));
        $proxy->expects('completarConHerramientas')->andReturn(new RespuestaAgenteDto(
            contenido: 'Etiqueta agregada correctamente en el tema 1 del curso 2.',
            llamadas: [],
            uso: new UsoDto(80, 15),
        ));
        $this->app->instance(ProxyIaContrato::class, $proxy);

        $moodle = Mockery::mock(MoodleContrato::class);
        $moodle->expects('crearEtiqueta')
            ->with('https://moodle.example.edu', 'tok-docente', 2, 1, '<p>Semana 1: Bienvenida</p>')
            ->andReturn(['cmid' => 45, 'instanceid' => 12, 'module' => 'label']);
        $this->app->instance(MoodleContrato::class, $moodle);

        $res = $this->actingAs($docenteA, 'api')->postJson('/api/ejecuciones-agente', [
            'agente_id' => $agente->id, 'modelo_id' => $modelo->id, 'mensaje' => 'Agrega etiqueta Semana 1 al tema 1 del curso 2',
        ]);

        $res->assertCreated()->assertJsonPath('data.estado', 'esperando_aprobacion');
        $aprobacionId = $res->json('data.aprobaciones.0.id');

        $this->actingAs($docenteA, 'api')->postJson("/api/aprobaciones/{$aprobacionId}/aprobar")
            ->assertOk()
            ->assertJsonPath('data.estado', 'ejecutada')
            ->assertJsonPath('data.resultado.cmid', 45);
    }
}
