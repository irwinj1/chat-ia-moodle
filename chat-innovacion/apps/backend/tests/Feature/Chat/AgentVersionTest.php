<?php

namespace Tests\Feature\Chat;

use App\Models\CtlAgente;
use App\Models\CtlAgenteVersion;
use App\Models\CtlModeloIa;
use App\Models\MntConversacion;
use App\Models\MntMensaje;
use App\Models\MntUsuario;
use App\Services\Agente\AgenteVersionService;
use App\Services\Chat\ChatService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AgentVersionTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_generacion_usa_y_registra_la_version_publicada_del_agente(): void
    {
        $usuario = MntUsuario::factory()->create();
        $modelo = CtlModeloIa::factory()->create(['clave_modelo' => 'qwen-local']);
        $usuario->modelos()->attach($modelo->id, ['otorgado_en' => now()]);
        $agente = CtlAgente::factory()->create([
            'prompt_sistema' => 'prompt legacy',
            'temperatura' => 0.7,
            'max_tokens' => 100,
        ]);
        $version = CtlAgenteVersion::query()->create([
            'agente_id' => $agente->id,
            'version' => 2,
            'nombre' => $agente->nombre,
            'descripcion' => $agente->descripcion,
            'prompt_sistema' => 'prompt publicado v2',
            'modelo_id' => null,
            'temperatura' => 0.25,
            'max_tokens' => 256,
            'herramientas' => [],
            'archivos' => [],
            'publicado_at' => now(),
        ]);
        $conversacion = MntConversacion::factory()->create([
            'usuario_id' => $usuario->id,
            'agente_id' => $agente->id,
            'modelo_id' => $modelo->id,
        ]);
        Http::fake([
            '*/chat/completions' => Http::response(
                "data: {\"choices\":[{\"delta\":{\"content\":\"respuesta\"}}]}\n\ndata: [DONE]\n\n",
                200,
                ['Content-Type' => 'text/event-stream'],
            ),
        ]);

        iterator_to_array(app(ChatService::class)->responder($usuario->id, $conversacion->id, 'pregunta'));

        $peticion = collect(Http::recorded())->last()[0];
        $cuerpo = json_decode($peticion->body(), true);
        $this->assertSame('prompt publicado v2', $cuerpo['messages'][0]['content']);
        $this->assertSame(0.25, $cuerpo['temperature']);
        $this->assertSame(256, $cuerpo['max_tokens']);

        $respuesta = MntMensaje::query()
            ->where('conversacion_id', $conversacion->id)
            ->where('rol', MntMensaje::ROL_ASISTENTE)
            ->firstOrFail();
        $this->assertSame($version->id, $respuesta->version_agente_id);

        $this->actingAs($usuario, 'api')
            ->getJson("/api/conversaciones/{$conversacion->id}/mensajes")
            ->assertOk()
            ->assertJsonPath('data.1.version_agente_id', $version->id);
    }

    public function test_publicar_siguiente_version_crea_snapshots_inmutables(): void
    {
        $actor = MntUsuario::factory()->admin()->create();
        $agente = CtlAgente::factory()->create([
            'nombre' => 'Tutor',
            'descripcion' => 'Tutor general',
            'prompt_sistema' => 'prompt antiguo',
        ]);
        $servicio = app(AgenteVersionService::class);

        $primera = $servicio->publicarSiguiente($agente->id, [
            'prompt_sistema' => 'prompt v1',
            'herramientas' => ['moodle_get_courses'],
            'archivos' => ['guia.md'],
        ], $actor->id);
        $segunda = $servicio->publicarSiguiente($agente->id, [
            'prompt_sistema' => 'prompt v2',
        ], $actor->id);

        $this->assertSame(1, $primera->version);
        $this->assertSame(2, $segunda->version);
        $this->assertSame('Tutor', $segunda->nombre);
        $this->assertSame('prompt v1', $primera->prompt_sistema);
        $this->assertSame('prompt v2', $agente->fresh()->versionActiva->prompt_sistema);
        $this->assertSame(['moodle_get_courses'], $primera->herramientas);
        $this->assertSame(['guia.md'], $primera->archivos);
    }
}
