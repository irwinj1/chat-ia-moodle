<?php

namespace Tests\Feature\Chat;

use App\Models\CtlAgente;
use App\Models\CtlModeloIa;
use App\Models\MntConversacion;
use App\Models\MntMensaje;
use App\Models\MntUsuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Conversaciones y generación de respuestas (RF-04, RF-05, RF-06, RF-09).
 */
class ConversacionTest extends TestCase
{
    use RefreshDatabase;

    private MntUsuario $usuario;

    private CtlModeloIa $modelo;

    private CtlAgente $agente;

    protected function setUp(): void
    {
        parent::setUp();

        $this->usuario = MntUsuario::factory()->create();
        $this->modelo  = CtlModeloIa::factory()->create(['clave_modelo' => 'openai/gpt-4o']);
        $this->agente  = CtlAgente::factory()->create(['prompt_sistema' => 'Eres un asistente institucional.']);

        $this->usuario->modelos()->attach($this->modelo->id, ['otorgado_en' => now()]);
    }

    private function conversacion(array $cambios = []): MntConversacion
    {
        return MntConversacion::factory()->create(array_merge([
            'usuario_id' => $this->usuario->id,
            'agente_id'  => $this->agente->id,
            'modelo_id'  => $this->modelo->id,
        ], $cambios));
    }

    private function sse(array $eventos): string
    {
        $cuerpo = '';

        foreach ($eventos as $evento) {
            $cuerpo .= 'data: ' . json_encode($evento) . "\n\n";
        }

        return $cuerpo . "data: [DONE]\n\n";
    }

    /**
     * Respuesta estándar del proveedor: dos fragmentos y el uso de tokens.
     */
    private function falsearProveedor(string ...$fragmentos): void
    {
        $eventos = array_map(
            static fn (string $t) => ['choices' => [['delta' => ['content' => $t]]]],
            $fragmentos,
        );
        $eventos[] = ['choices' => [], 'usage' => ['prompt_tokens' => 15, 'completion_tokens' => 40]];

        Http::fake(['*/chat/completions' => Http::response($this->sse($eventos), 200, [
            'x-litellm-call-id' => 'req-generacion',
        ])]);
    }

    // ── CRUD de conversaciones ──────────────────────────────────

    public function test_crea_una_conversacion(): void
    {
        $this->actingAs($this->usuario, 'api')
            ->postJson('/api/conversaciones', [
                'agente_id' => $this->agente->id,
                'modelo_id' => $this->modelo->id,
            ])
            ->assertCreated()
            ->assertJsonPath('data.titulo', 'Conversación nueva');

        $this->assertSame(1, MntConversacion::where('usuario_id', $this->usuario->id)->count());
    }

    public function test_no_crea_una_conversacion_con_un_modelo_sin_permiso(): void
    {
        $ajeno = CtlModeloIa::factory()->create();

        $this->actingAs($this->usuario, 'api')
            ->postJson('/api/conversaciones', ['agente_id' => $this->agente->id, 'modelo_id' => $ajeno->id])
            ->assertForbidden()
            ->assertJsonPath('codigo', 'MODELO_NO_AUTORIZADO');

        $this->assertSame(0, MntConversacion::count());
    }

    public function test_no_crea_una_conversacion_con_un_agente_inactivo(): void
    {
        $inactivo = CtlAgente::factory()->inactivo()->create();

        $this->actingAs($this->usuario, 'api')
            ->postJson('/api/conversaciones', ['agente_id' => $inactivo->id, 'modelo_id' => $this->modelo->id])
            ->assertStatus(422)
            ->assertJsonPath('codigo', 'AGENTE_INACTIVO');
    }

    public function test_solo_lista_las_conversaciones_propias(): void
    {
        $this->conversacion();
        MntConversacion::factory()->create(); // de otro usuario

        $this->actingAs($this->usuario, 'api')
            ->getJson('/api/conversaciones')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('total', 1);
    }

    public function test_responde_404_al_abrir_la_conversacion_de_otro(): void
    {
        $ajena = MntConversacion::factory()->create();

        // 404 y no 403: así no se revela que el identificador existe
        $this->actingAs($this->usuario, 'api')
            ->getJson("/api/conversaciones/{$ajena->id}")
            ->assertNotFound()
            ->assertJsonPath('codigo', 'CONVERSACION_NO_ENCONTRADA');
    }

    public function test_renombra_una_conversacion(): void
    {
        $conversacion = $this->conversacion();

        $this->actingAs($this->usuario, 'api')
            ->patchJson("/api/conversaciones/{$conversacion->id}", ['titulo' => 'Presupuesto 2027'])
            ->assertOk();

        $this->assertSame('Presupuesto 2027', $conversacion->fresh()->titulo);
    }

    public function test_no_permite_cambiar_a_un_modelo_sin_permiso(): void
    {
        $conversacion = $this->conversacion();
        $ajeno = CtlModeloIa::factory()->create();

        $this->actingAs($this->usuario, 'api')
            ->patchJson("/api/conversaciones/{$conversacion->id}", ['modelo_id' => $ajeno->id])
            ->assertForbidden();

        $this->assertSame($this->modelo->id, $conversacion->fresh()->modelo_id);
    }

    public function test_permite_cambiar_el_agente_de_una_conversacion_y_volver_a_chat_general(): void
    {
        $conversacion = $this->conversacion();
        $otroAgente = CtlAgente::factory()->create(['nombre' => 'Segundo asistente']);

        $this->actingAs($this->usuario, 'api')
            ->patchJson("/api/conversaciones/{$conversacion->id}", ['agente_id' => $otroAgente->id])
            ->assertOk();

        $this->assertSame($otroAgente->id, $conversacion->fresh()->agente_id);

        $this->actingAs($this->usuario, 'api')
            ->patchJson("/api/conversaciones/{$conversacion->id}", ['agente_id' => null])
            ->assertOk();

        $this->assertNull($conversacion->fresh()->agente_id);
    }

    public function test_no_permite_cambiar_a_un_agente_inactivo(): void
    {
        $conversacion = $this->conversacion();
        $inactivo = CtlAgente::factory()->inactivo()->create();

        $this->actingAs($this->usuario, 'api')
            ->patchJson("/api/conversaciones/{$conversacion->id}", ['agente_id' => $inactivo->id])
            ->assertStatus(422)
            ->assertJsonPath('codigo', 'AGENTE_INACTIVO');

        $this->assertSame($this->agente->id, $conversacion->fresh()->agente_id);
    }

    public function test_borra_la_conversacion_y_sus_mensajes(): void
    {
        $conversacion = $this->conversacion();
        MntMensaje::factory()->count(2)->create(['conversacion_id' => $conversacion->id]);

        $this->actingAs($this->usuario, 'api')
            ->deleteJson("/api/conversaciones/{$conversacion->id}")
            ->assertOk();

        $this->assertSame(0, MntConversacion::count());
        $this->assertSame(0, MntMensaje::count());
    }

    public function test_lista_los_mensajes_en_orden(): void
    {
        $conversacion = $this->conversacion();
        MntMensaje::factory()->create(['conversacion_id' => $conversacion->id, 'contenido' => 'primero']);
        MntMensaje::factory()->delAsistente()->create(['conversacion_id' => $conversacion->id, 'contenido' => 'segundo']);

        $this->actingAs($this->usuario, 'api')
            ->getJson("/api/conversaciones/{$conversacion->id}/mensajes")
            ->assertOk()
            ->assertJsonPath('data.0.contenido', 'primero')
            ->assertJsonPath('data.1.contenido', 'segundo');
    }

    // ── Generación en streaming ─────────────────────────────────

    public function test_responde_con_un_stream_de_eventos(): void
    {
        $this->falsearProveedor('Hola', ' mundo');
        $conversacion = $this->conversacion();

        $respuesta = $this->actingAs($this->usuario, 'api')
            ->post("/api/conversaciones/{$conversacion->id}/mensajes", ['contenido' => '¿Hola?']);

        $respuesta->assertOk();
        $respuesta->assertHeader('content-type', 'text/event-stream; charset=utf-8');
        $respuesta->assertHeader('X-Accel-Buffering', 'no');

        $cuerpo = $respuesta->streamedContent();

        $this->assertStringContainsString('event: inicio', $cuerpo);
        $this->assertStringContainsString('event: fragmento', $cuerpo);
        $this->assertStringContainsString('Hola', $cuerpo);
        $this->assertStringContainsString('event: fin', $cuerpo);
    }

    public function test_guarda_la_respuesta_completa_con_sus_tokens(): void
    {
        $this->falsearProveedor('Una ', 'respuesta');
        $conversacion = $this->conversacion();

        $this->actingAs($this->usuario, 'api')
            ->post("/api/conversaciones/{$conversacion->id}/mensajes", ['contenido' => 'pregunta'])
            ->streamedContent();

        $respuesta = MntMensaje::where('rol', MntMensaje::ROL_ASISTENTE)->firstOrFail();

        $this->assertSame('Una respuesta', $respuesta->contenido);
        $this->assertSame(MntMensaje::ESTADO_COMPLETO, $respuesta->estado);
        $this->assertSame(15, $respuesta->tokens_prompt);
        $this->assertSame(40, $respuesta->tokens_respuesta);
        $this->assertSame('req-generacion', $respuesta->id_peticion_proxy);
        $this->assertSame($this->modelo->id, $respuesta->modelo_id);
    }

    public function test_guarda_tambien_el_mensaje_del_usuario(): void
    {
        $this->falsearProveedor('ok');
        $conversacion = $this->conversacion();

        $this->actingAs($this->usuario, 'api')
            ->post("/api/conversaciones/{$conversacion->id}/mensajes", ['contenido' => 'mi pregunta'])
            ->streamedContent();

        $mensaje = MntMensaje::where('rol', MntMensaje::ROL_USUARIO)->firstOrFail();
        $this->assertSame('mi pregunta', $mensaje->contenido);
    }

    public function test_la_primera_pregunta_da_titulo_a_la_conversacion(): void
    {
        $this->falsearProveedor('ok');
        $conversacion = $this->conversacion(['titulo' => 'Conversación nueva']);

        $this->actingAs($this->usuario, 'api')
            ->post("/api/conversaciones/{$conversacion->id}/mensajes", ['contenido' => '¿Cuál es el presupuesto de 2027?'])
            ->streamedContent();

        $this->assertSame('¿Cuál es el presupuesto de 2027?', $conversacion->fresh()->titulo);
    }

    public function test_envia_el_prompt_del_agente_y_el_historial(): void
    {
        $this->falsearProveedor('ok');
        $conversacion = $this->conversacion();

        MntMensaje::factory()->create(['conversacion_id' => $conversacion->id, 'contenido' => 'anterior del usuario']);
        MntMensaje::factory()->delAsistente()->create(['conversacion_id' => $conversacion->id, 'contenido' => 'anterior del asistente']);

        $this->actingAs($this->usuario, 'api')
            ->post("/api/conversaciones/{$conversacion->id}/mensajes", ['contenido' => 'nueva pregunta'])
            ->streamedContent();

        Http::assertSent(function ($request) {
            $mensajes = $request['messages'];

            return $mensajes[0]['role'] === 'system'
                && $mensajes[0]['content'] === 'Eres un asistente institucional.'
                && $mensajes[1]['content'] === 'anterior del usuario'
                && $mensajes[2]['role'] === 'assistant'
                && end($mensajes)['content'] === 'nueva pregunta'
                && $request['model'] === 'openai/gpt-4o';
        });
    }

    public function test_recorta_el_historial_al_limite_configurado(): void
    {
        config(['chat.mensajes_contexto' => 2]);
        $this->falsearProveedor('ok');
        $conversacion = $this->conversacion();

        foreach (range(1, 8) as $i) {
            MntMensaje::factory()->create(['conversacion_id' => $conversacion->id, 'contenido' => "viejo {$i}"]);
        }

        $this->actingAs($this->usuario, 'api')
            ->post("/api/conversaciones/{$conversacion->id}/mensajes", ['contenido' => 'actual'])
            ->streamedContent();

        Http::assertSent(function ($request) {
            // system + 2 del historial + el actual
            return count($request['messages']) === 4
                && $request['messages'][1]['content'] === 'viejo 7'
                && $request['messages'][2]['content'] === 'viejo 8';
        });
    }

    public function test_un_fallo_del_proveedor_emite_un_evento_de_error_y_guarda_el_parcial(): void
    {
        Http::fake(['*/chat/completions' => Http::response(['error' => 'x'], 503)]);
        $conversacion = $this->conversacion();

        $cuerpo = $this->actingAs($this->usuario, 'api')
            ->post("/api/conversaciones/{$conversacion->id}/mensajes", ['contenido' => 'pregunta'])
            ->streamedContent();

        $this->assertStringContainsString('event: error', $cuerpo);
        $this->assertStringContainsString('PROXY_NO_DISPONIBLE', $cuerpo);
        $this->assertStringNotContainsString('event: fin', $cuerpo);

        $respuesta = MntMensaje::where('rol', MntMensaje::ROL_ASISTENTE)->firstOrFail();
        $this->assertSame(MntMensaje::ESTADO_ERROR, $respuesta->estado);
    }

    public function test_rechaza_un_mensaje_vacio(): void
    {
        $conversacion = $this->conversacion();

        $this->actingAs($this->usuario, 'api')
            ->postJson("/api/conversaciones/{$conversacion->id}/mensajes", ['contenido' => ''])
            ->assertStatus(422)
            ->assertJsonPath('errors.contenido.0', 'El mensaje es obligatorio');
    }

    public function test_rechaza_un_mensaje_demasiado_largo(): void
    {
        config(['chat.max_caracteres_mensaje' => 50]);
        $conversacion = $this->conversacion();

        $this->actingAs($this->usuario, 'api')
            ->postJson("/api/conversaciones/{$conversacion->id}/mensajes", ['contenido' => str_repeat('a', 51)])
            ->assertStatus(422)
            ->assertJsonPath('errors.contenido.0', 'El mensaje no puede superar 50 caracteres');
    }

    public function test_corta_cuando_se_agota_la_cuota_diaria(): void
    {
        config(['chat.tokens_diarios_por_usuario' => 10]);
        $conversacion = $this->conversacion();

        MntMensaje::factory()->delAsistente()->create([
            'conversacion_id'  => $conversacion->id,
            'tokens_respuesta' => 500,
        ]);

        $this->actingAs($this->usuario, 'api')
            ->postJson("/api/conversaciones/{$conversacion->id}/mensajes", ['contenido' => 'otra pregunta'])
            ->assertStatus(429)
            ->assertJsonPath('codigo', 'CUOTA_AGOTADA');

        Http::assertNothingSent();
    }

    public function test_no_responde_en_la_conversacion_de_otro(): void
    {
        $ajena = MntConversacion::factory()->create();

        $this->actingAs($this->usuario, 'api')
            ->postJson("/api/conversaciones/{$ajena->id}/mensajes", ['contenido' => 'hola'])
            ->assertNotFound();

        Http::assertNothingSent();
    }
}
