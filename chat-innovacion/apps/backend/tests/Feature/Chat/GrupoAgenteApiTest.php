<?php

namespace Tests\Feature\Chat;

use App\Models\CtlAgente;
use App\Models\CtlGrupo;
use App\Models\CtlModeloIa;
use App\Models\MntUsuario;
use App\Services\Agente\AgenteService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GrupoAgenteApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_crea_grupos_docentes_y_estudiantes(): void
    {
        $this->seed(\Database\Seeders\CtlGrupoSeeder::class);

        $this->assertDatabaseHas('ctl_grupo', ['slug' => 'docentes', 'nombre' => 'Docentes']);
        $this->assertDatabaseHas('ctl_grupo', ['slug' => 'estudiantes', 'nombre' => 'Estudiantes']);
    }

    public function test_administrador_gestiona_grupos_y_segmenta_agentes_por_grupo(): void
    {
        $admin = MntUsuario::factory()->admin()->create();
        $docente = MntUsuario::factory()->create();
        $estudiante = MntUsuario::factory()->create();
        $modelo = CtlModeloIa::factory()->create(['activo' => true]);
        $docente->modelos()->attach($modelo->id);
        $estudiante->modelos()->attach($modelo->id);

        $grupoDocentes = $this->actingAs($admin, 'api')
            ->postJson('/api/grupos', ['nombre' => 'Docentes', 'descripcion' => 'Personal docente'])
            ->assertCreated()
            ->json('data.id');

        $grupoEstudiantes = $this->actingAs($admin, 'api')
            ->postJson('/api/grupos', ['nombre' => 'Estudiantes', 'descripcion' => 'Estudiantes'])
            ->assertCreated()
            ->json('data.id');

        $agenteGeneral = CtlAgente::factory()->create(['nombre' => 'Asistente general', 'activo' => true]);
        $agenteDocente = CtlAgente::factory()->create(['nombre' => 'Evaluador Moodle', 'activo' => true]);
        $agenteEstudiante = CtlAgente::factory()->create(['nombre' => 'Tutor de estudio', 'activo' => true]);

        $this->actingAs($admin, 'api')->putJson("/api/grupos/{$grupoDocentes}/agentes", ['agente_ids' => [$agenteDocente->id]])->assertOk();
        $this->actingAs($admin, 'api')->putJson("/api/grupos/{$grupoEstudiantes}/agentes", ['agente_ids' => [$agenteEstudiante->id]])->assertOk();
        $this->actingAs($admin, 'api')->putJson("/api/grupos/{$grupoDocentes}/usuarios", ['usuario_ids' => [$docente->id]])->assertOk();
        $this->actingAs($admin, 'api')->putJson("/api/grupos/{$grupoEstudiantes}/usuarios", ['usuario_ids' => [$estudiante->id]])->assertOk();

        $docenteIds = collect($this->actingAs($docente, 'api')->getJson('/api/agentes')->assertOk()->json('data'))->pluck('id')->all();
        $this->assertEqualsCanonicalizing([$agenteGeneral->id, $agenteDocente->id], $docenteIds);

        $estudianteIds = collect($this->actingAs($estudiante, 'api')->getJson('/api/agentes')->assertOk()->json('data'))->pluck('id')->all();
        $this->assertEqualsCanonicalizing([$agenteGeneral->id, $agenteEstudiante->id], $estudianteIds);

        $adminIds = collect($this->actingAs($admin, 'api')->getJson('/api/agentes')->assertOk()->json('data'))->pluck('id')->all();
        $this->assertEqualsCanonicalizing([$agenteGeneral->id, $agenteDocente->id, $agenteEstudiante->id], $adminIds);

        $this->actingAs($estudiante, 'api')
            ->postJson('/api/conversaciones', ['agente_id' => $agenteDocente->id, 'modelo_id' => $modelo->id])
            ->assertForbidden()
            ->assertJsonPath('codigo', 'AGENTE_NO_AUTORIZADO');

        $this->actingAs($docente, 'api')
            ->postJson('/api/conversaciones', ['agente_id' => $agenteDocente->id, 'modelo_id' => $modelo->id])
            ->assertCreated();
    }

    public function test_administrador_crea_agente_con_archivos_md_json_y_compone_prompt_efectivo(): void
    {
        $admin = MntUsuario::factory()->admin()->create();
        $grupo = CtlGrupo::create(['nombre' => 'Docentes', 'slug' => 'docentes', 'activo' => true]);

        $respuesta = $this->actingAs($admin, 'api')
            ->postJson('/api/agentes', [
                'nombre'         => 'Diseñador Curricular',
                'descripcion'    => 'Asistente para diseñar planes de clase',
                'prompt_sistema' => 'Eres un experto en diseño instruccional.',
                'temperatura'    => 0.4,
                'herramientas'   => ['workspace_read_file'],
                'grupo_ids'      => [$grupo->id],
                'archivos'       => [
                    ['nombre' => 'reglas-docentes.md', 'tipo' => 'md', 'contenido' => '# Reglas\nUsa rúbricas claras.'],
                    ['nombre' => 'escala.json', 'tipo' => 'json', 'contenido' => '{"min":0,"max":10}'],
                ],
            ])
            ->assertCreated()
            ->assertJsonPath('data.nombre', 'Diseñador Curricular')
            ->assertJsonPath('data.version_activa', 1)
            ->assertJsonPath('data.grupos.0.slug', 'docentes');

        $agente = CtlAgente::with('versionActiva')->findOrFail((int) $respuesta->json('data.id'));
        $prompt = app(AgenteService::class)->promptEfectivo($agente, $agente->versionActiva);

        $this->assertStringContainsString('Eres un experto en diseño instruccional.', $prompt);
        $this->assertStringContainsString('Documento de comportamiento: reglas-docentes.md', $prompt);
        $this->assertStringContainsString('Documento de comportamiento: escala.json', $prompt);
    }

    public function test_administrador_importa_agentes_desde_json_y_markdown(): void
    {
        $admin = MntUsuario::factory()->admin()->create();
        $grupo = CtlGrupo::create(['nombre' => 'Estudiantes', 'slug' => 'estudiantes', 'activo' => true]);

        $json = json_encode([
            'agents' => ['list' => [[
                'id'           => 'tutor-python',
                'name'         => 'Tutor Python',
                'description'  => 'Acompaña prácticas de Python',
                'systemPrompt' => 'Explica con ejemplos cortos.',
                'tools'        => ['workspace_read_file'],
            ]]],
        ], JSON_THROW_ON_ERROR);

        $this->actingAs($admin, 'api')
            ->postJson('/api/agentes/importar', [
                'formato' => 'json', 'contenido' => $json, 'aplicar' => true, 'activar' => true, 'grupo_ids' => [$grupo->id],
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'applied')
            ->assertJsonPath('data.counts.to_create', 1);

        $this->actingAs($admin, 'api')
            ->postJson('/api/agentes/importar', [
                'formato'        => 'md',
                'nombre_archivo' => 'tutor-matematica.md',
                'contenido'      => "# Tutor de Matemática\n\nGuía paso a paso.",
                'aplicar'        => true,
                'activar'        => true,
                'grupo_ids'      => [$grupo->id],
            ])
            ->assertOk()
            ->assertJsonPath('data.agents.0.nombre', 'Tutor de Matemática');

        $this->assertDatabaseHas('ctl_agente', ['external_id' => 'tutor-python', 'activo' => true]);
        $this->assertDatabaseHas('ctl_agente', ['nombre' => 'Tutor de Matemática', 'activo' => true]);
    }

    public function test_usuario_normal_no_puede_administrar_grupos_ni_catalogo_de_agentes(): void
    {
        $usuario = MntUsuario::factory()->create();

        $this->actingAs($usuario, 'api')->getJson('/api/grupos')->assertForbidden();
        $this->actingAs($usuario, 'api')->postJson('/api/grupos', ['nombre' => 'X'])->assertForbidden();
        $this->actingAs($usuario, 'api')->getJson('/api/agentes/catalogo')->assertForbidden();
        $this->actingAs($usuario, 'api')->postJson('/api/agentes', [])->assertForbidden();
    }
}
