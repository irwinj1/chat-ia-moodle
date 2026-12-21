<?php

namespace Tests\Feature\Chat;

use App\Exceptions\ApiException;
use App\Models\CtlAgente;
use App\Models\CtlModeloIa;
use App\Models\MntConversacion;
use App\Models\MntMensaje;
use App\Models\MntUsuario;
use App\Services\Chat\ChatService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * La plataforma es un chat general: el agente es opcional.
 *
 * Existe porque el agente era obligatorio y el modelo acababa respondiendo
 * con una personalidad que el usuario no había pedido ("Soy tu analista de
 * datos"). Sin agente se usa el prompt neutro de config/chat.php.
 */
class ChatGeneralTest extends TestCase
{
    use RefreshDatabase;

    private function usuarioConModelo(): array
    {
        $usuario = MntUsuario::factory()->create();
        $modelo  = CtlModeloIa::factory()->create(['clave_modelo' => 'vertex/gemini']);
        $usuario->modelos()->attach($modelo->id, ['otorgado_en' => now()]);

        return [$usuario, $modelo];
    }

    /** Captura lo que se le envió al proxy */
    private function fingirProxy(): void
    {
        Http::fake(['*/chat/completions' => Http::response(
            "data: {\"choices\":[{\"delta\":{\"content\":\"hola\"}}]}\n\ndata: [DONE]\n\n",
            200,
            ['Content-Type' => 'text/event-stream'],
        )]);
    }

    private function cuerpoEnviado(): array
    {
        $registro = collect(Http::recorded())->last();
        $this->assertNotNull($registro, 'No se registró ninguna petición al proxy');

        return json_decode($registro[0]->body(), true);
    }

    // ── Crear sin agente ────────────────────────────────────────

    public function test_crea_una_conversacion_sin_agente(): void
    {
        [$usuario, $modelo] = $this->usuarioConModelo();

        $this->actingAs($usuario, 'api')
            ->postJson('/api/conversaciones', ['modelo_id' => $modelo->id])
            ->assertCreated();

        $this->assertNull(MntConversacion::first()->agente_id);
    }

    public function test_crea_una_conversacion_con_agente_null_explicito(): void
    {
        [$usuario, $modelo] = $this->usuarioConModelo();

        $this->actingAs($usuario, 'api')
            ->postJson('/api/conversaciones', ['modelo_id' => $modelo->id, 'agente_id' => null])
            ->assertCreated();

        $this->assertNull(MntConversacion::first()->agente_id);
    }

    public function test_el_agente_sigue_siendo_posible_para_quien_lo_quiera(): void
    {
        [$usuario, $modelo] = $this->usuarioConModelo();
        $agente = CtlAgente::factory()->create();

        $this->actingAs($usuario, 'api')
            ->postJson('/api/conversaciones', ['modelo_id' => $modelo->id, 'agente_id' => $agente->id])
            ->assertCreated();

        $this->assertSame($agente->id, MntConversacion::first()->agente_id);
    }

    public function test_el_modelo_sigue_siendo_obligatorio(): void
    {
        $usuario = MntUsuario::factory()->create();

        $this->actingAs($usuario, 'api')
            ->postJson('/api/conversaciones', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors('modelo_id');
    }

    // ── Lo que se le manda al modelo ────────────────────────────

    public function test_sin_agente_se_envia_el_prompt_neutro_de_la_configuracion(): void
    {
        config(['chat.prompt_sistema' => 'Eres un asistente útil.']);
        [$usuario, $modelo] = $this->usuarioConModelo();
        $conversacion = MntConversacion::factory()->create([
            'usuario_id' => $usuario->id,
            'modelo_id'  => $modelo->id,
            'agente_id'  => null,
        ]);
        $this->fingirProxy();

        iterator_to_array(app(ChatService::class)->responder($usuario->id, $conversacion->id, 'hola'));

        $enviado = $this->cuerpoEnviado();
        $this->assertSame('system', $enviado['messages'][0]['role']);
        $this->assertSame('Eres un asistente útil.', $enviado['messages'][0]['content']);
    }

    public function test_sin_agente_no_se_impone_ninguna_personalidad(): void
    {
        [$usuario, $modelo] = $this->usuarioConModelo();
        $conversacion = MntConversacion::factory()->create([
            'usuario_id' => $usuario->id,
            'modelo_id'  => $modelo->id,
            'agente_id'  => null,
        ]);
        $this->fingirProxy();

        iterator_to_array(app(ChatService::class)->responder($usuario->id, $conversacion->id, 'hola'));

        // Este era el síntoma: el modelo se presentaba como analista de datos
        $contenido = $this->cuerpoEnviado()['messages'][0]['content'];
        $this->assertStringNotContainsString('analista', mb_strtolower($contenido));
        $this->assertStringNotContainsString('programación', mb_strtolower($contenido));
    }

    public function test_un_prompt_vacio_envia_la_conversacion_sin_mensaje_de_sistema(): void
    {
        config(['chat.prompt_sistema' => '']);
        [$usuario, $modelo] = $this->usuarioConModelo();
        $conversacion = MntConversacion::factory()->create([
            'usuario_id' => $usuario->id,
            'modelo_id'  => $modelo->id,
            'agente_id'  => null,
        ]);
        $this->fingirProxy();

        iterator_to_array(app(ChatService::class)->responder($usuario->id, $conversacion->id, 'hola'));

        $mensajes = $this->cuerpoEnviado()['messages'];
        $this->assertSame('user', $mensajes[0]['role']);
        $this->assertCount(1, $mensajes);
    }

    public function test_con_agente_manda_el_prompt_del_agente(): void
    {
        [$usuario, $modelo] = $this->usuarioConModelo();
        $agente = CtlAgente::factory()->create(['prompt_sistema' => 'Eres un analista de datos.']);
        $conversacion = MntConversacion::factory()->create([
            'usuario_id' => $usuario->id,
            'modelo_id'  => $modelo->id,
            'agente_id'  => $agente->id,
        ]);
        $this->fingirProxy();

        iterator_to_array(app(ChatService::class)->responder($usuario->id, $conversacion->id, 'hola'));

        $this->assertSame('Eres un analista de datos.', $this->cuerpoEnviado()['messages'][0]['content']);
    }

    public function test_sin_agente_usa_la_temperatura_por_defecto(): void
    {
        config(['chat.temperatura_por_defecto' => 0.55]);
        [$usuario, $modelo] = $this->usuarioConModelo();
        $conversacion = MntConversacion::factory()->create([
            'usuario_id' => $usuario->id,
            'modelo_id'  => $modelo->id,
            'agente_id'  => null,
        ]);
        $this->fingirProxy();

        iterator_to_array(app(ChatService::class)->responder($usuario->id, $conversacion->id, 'hola'));

        $this->assertSame(0.55, $this->cuerpoEnviado()['temperature']);
    }

    public function test_exige_virtual_key_por_docente_cuando_el_modo_estricto_esta_activo(): void
    {
        config(['services.proxy_ia.require_user_virtual_key' => true]);
        [$usuario, $modelo] = $this->usuarioConModelo();
        $conversacion = MntConversacion::factory()->create([
            'usuario_id' => $usuario->id,
            'modelo_id'  => $modelo->id,
            'agente_id'  => null,
        ]);

        $this->expectException(ApiException::class);
        $this->expectExceptionMessage('El docente no tiene una Virtual Key de LiteLLM asignada');

        app(ChatService::class)->responder($usuario->id, $conversacion->id, 'hola');
    }

    public function test_usa_la_virtual_key_litellm_del_docente_en_su_generacion(): void
    {
        [$usuario, $modelo] = $this->usuarioConModelo();
        $usuario->litellm_virtual_key = 'sk-docente-xyz';
        $usuario->save();
        $conversacion = MntConversacion::factory()->create([
            'usuario_id' => $usuario->id,
            'modelo_id'  => $modelo->id,
            'agente_id'  => null,
        ]);
        $this->fingirProxy();

        iterator_to_array(app(ChatService::class)->responder($usuario->id, $conversacion->id, 'hola'));

        $registro = collect(Http::recorded())->last();
        $this->assertNotNull($registro);
        $this->assertTrue($registro[0]->hasHeader('Authorization', 'Bearer sk-docente-xyz'));
    }

    public function test_el_historial_se_mantiene_en_un_chat_sin_agente(): void
    {
        [$usuario, $modelo] = $this->usuarioConModelo();
        $conversacion = MntConversacion::factory()->create([
            'usuario_id' => $usuario->id,
            'modelo_id'  => $modelo->id,
            'agente_id'  => null,
        ]);
        MntMensaje::factory()->create([
            'conversacion_id' => $conversacion->id,
            'rol'             => MntMensaje::ROL_USUARIO,
            'contenido'       => 'mi pregunta anterior',
            'estado'          => MntMensaje::ESTADO_COMPLETO,
        ]);
        $this->fingirProxy();

        iterator_to_array(app(ChatService::class)->responder($usuario->id, $conversacion->id, 'la siguiente'));

        $contenidos = array_column($this->cuerpoEnviado()['messages'], 'content');
        $this->assertContains('mi pregunta anterior', $contenidos);
        $this->assertContains('la siguiente', $contenidos);
    }
}
