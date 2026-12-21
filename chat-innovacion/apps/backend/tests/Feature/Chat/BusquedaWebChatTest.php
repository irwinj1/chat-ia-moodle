<?php

namespace Tests\Feature\Chat;

use App\Integrations\BusquedaWeb\BusquedaWebCliente;
use App\Integrations\BusquedaWeb\BusquedaWebContrato;
use App\Integrations\BusquedaWeb\Dto\ResultadoBusquedaWebDto;
use App\Models\CtlModeloIa;
use App\Models\MntConversacion;
use App\Models\MntMensaje;
use App\Models\MntUsuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Mockery;
use Tests\TestCase;

class BusquedaWebChatTest extends TestCase
{
    use RefreshDatabase;

    private function crearEntorno(): array
    {
        $usuario = MntUsuario::factory()->create();
        $modelo = CtlModeloIa::factory()->create(['clave_modelo' => 'ollama/qwen3.8']);
        $usuario->modelos()->attach($modelo->id, ['otorgado_en' => now()]);
        $conversacion = MntConversacion::factory()->create([
            'usuario_id' => $usuario->id,
            'modelo_id'  => $modelo->id,
            'agente_id'  => null,
        ]);

        return [$usuario, $modelo, $conversacion];
    }

    public function test_cliente_searxng_sanea_resultados_y_usa_respaldo_duckduckgo_si_falla(): void
    {
        Http::fake([
            'http://searxng:8080/search*' => Http::response([
                'results' => [
                    [
                        'title'         => 'Laravel <b>13</b> Release Notes',
                        'url'           => 'https://laravel.com/docs/13.x/releases',
                        'content'       => 'Laravel 13 es la versión estable más reciente.',
                        'publishedDate' => '2026-03-17',
                        'engine'        => 'google',
                    ],
                    [
                        'title'   => 'Enlace inseguro',
                        'url'     => 'javascript:alert(1)',
                        'content' => 'Debe descartarse.',
                    ],
                ],
            ], 200),
        ]);

        $cliente = new BusquedaWebCliente(
            habilitada: true,
            proveedor: 'searxng',
            proveedorRespaldo: 'duckduckgo',
            searxngUrl: 'http://searxng:8080',
            litellmBaseUrl: 'http://litellm:4000/v1',
            litellmApiKey: '',
            litellmSearchTool: 'litellm-searxng',
            tavilyApiKey: '',
            braveApiKey: '',
            timeout: 5,
            maxResultados: 5,
            maxCaracteresResumen: 300,
        );

        $resultados = $cliente->buscar('ultima version de laravel');

        $this->assertCount(1, $resultados);
        $this->assertSame('Laravel 13 Release Notes', $resultados[0]->titulo);
        $this->assertSame('https://laravel.com/docs/13.x/releases', $resultados[0]->url);
        $this->assertSame('2026-03-17', $resultados[0]->publicadoEn);
    }

    public function test_cliente_usa_respaldo_duckduckgo_cuando_searxng_no_responde(): void
    {
        Http::fake([
            'http://searxng:8080/search*'     => Http::response('error', 503),
            'https://html.duckduckgo.com/*'   => Http::response(
                '<div class="result"><a class="result__a" href="https://duckduckgo.com/l/?uddg=https%3A%2F%2Flaravel.com%2Fdocs%2F13.x">Laravel 13 Docs</a><a class="result__snippet">Documentación oficial de Laravel 13.</a></div>',
                200,
            ),
        ]);

        $cliente = new BusquedaWebCliente(
            habilitada: true,
            proveedor: 'searxng',
            proveedorRespaldo: 'duckduckgo',
            searxngUrl: 'http://searxng:8080',
            litellmBaseUrl: 'http://litellm:4000/v1',
            litellmApiKey: '',
            litellmSearchTool: 'litellm-searxng',
            tavilyApiKey: '',
            braveApiKey: '',
            timeout: 5,
            maxResultados: 5,
            maxCaracteresResumen: 300,
        );

        $resultados = $cliente->buscar('ultima version de laravel');

        $this->assertCount(1, $resultados);
        $this->assertSame('Laravel 13 Docs', $resultados[0]->titulo);
        $this->assertSame('https://laravel.com/docs/13.x', $resultados[0]->url);
    }

    public function test_chat_con_buscar_web_inyecta_fuentes_y_las_guarda_en_el_mensaje(): void
    {
        [$usuario, , $conversacion] = $this->crearEntorno();

        $buscador = Mockery::mock(BusquedaWebContrato::class);
        $buscador->shouldReceive('estaHabilitada')->once()->andReturn(true);
        $buscador->shouldReceive('buscar')->once()->with('¿Cuál es la última versión de Laravel?', 5)->andReturn([
            new ResultadoBusquedaWebDto(
                titulo: 'Laravel 13 Release Notes',
                url: 'https://laravel.com/docs/13.x/releases',
                resumen: 'Laravel 13 fue lanzado en marzo de 2026.',
                publicadoEn: '2026-03-17',
                fuente: 'searxng',
            ),
        ]);
        $this->app->instance(BusquedaWebContrato::class, $buscador);

        Http::fake([
            '*/chat/completions' => Http::response(
                "data: {\"choices\":[{\"delta\":{\"content\":\"La última versión es Laravel 13 [1].\"}}]}\n\ndata: {\"choices\":[],\"usage\":{\"prompt_tokens\":80,\"completion_tokens\":12}}\n\ndata: [DONE]\n\n",
                200,
                ['Content-Type' => 'text/event-stream'],
            ),
        ]);

        $respuesta = $this->actingAs($usuario, 'api')->post("/api/conversaciones/{$conversacion->id}/mensajes", [
            'contenido'  => '¿Cuál es la última versión de Laravel?',
            'buscar_web' => true,
        ]);

        $respuesta->assertOk();
        $stream = $respuesta->streamedContent();

        $this->assertStringContainsString('event: estado', $stream);
        $this->assertStringContainsString('buscando_web', $stream);
        $this->assertStringContainsString('event: fuentes', $stream);
        $this->assertStringContainsString('https://laravel.com/docs/13.x/releases', $stream);
        $this->assertStringContainsString('event: fin', $stream);

        Http::assertSent(function ($request) {
            $mensajes = $request['messages'];
            $sistemaWeb = collect($mensajes)->first(
                static fn (array $m): bool => $m['role'] === 'system' && str_contains($m['content'], 'Resultados de búsqueda web:'),
            );

            return $sistemaWeb !== null
                && str_contains($sistemaWeb['content'], 'Laravel 13 Release Notes')
                && str_contains($sistemaWeb['content'], 'Fecha actual:');
        });

        $mensajeAsistente = MntMensaje::where('rol', MntMensaje::ROL_ASISTENTE)->firstOrFail();
        $this->assertCount(1, $mensajeAsistente->fuentes_web);
        $this->assertSame('https://laravel.com/docs/13.x/releases', $mensajeAsistente->fuentes_web[0]['url']);

        $this->actingAs($usuario, 'api')
            ->getJson("/api/conversaciones/{$conversacion->id}/mensajes")
            ->assertOk()
            ->assertJsonPath('data.1.fuentes_web.0.titulo', 'Laravel 13 Release Notes');
    }

    public function test_rechaza_buscar_web_si_esta_deshabilitada_antes_del_stream(): void
    {
        [$usuario, , $conversacion] = $this->crearEntorno();

        $buscador = Mockery::mock(BusquedaWebContrato::class);
        $buscador->shouldReceive('estaHabilitada')->once()->andReturn(false);
        $this->app->instance(BusquedaWebContrato::class, $buscador);

        $this->actingAs($usuario, 'api')
            ->postJson("/api/conversaciones/{$conversacion->id}/mensajes", [
                'contenido'  => '¿Última versión de Laravel?',
                'buscar_web' => true,
            ])
            ->assertStatus(422)
            ->assertJsonPath('codigo', 'BUSQUEDA_WEB_DESHABILITADA');
    }

    public function test_si_falla_el_buscador_web_el_chat_continua_respondiendo(): void
    {
        [$usuario, , $conversacion] = $this->crearEntorno();

        $buscador = Mockery::mock(BusquedaWebContrato::class);
        $buscador->shouldReceive('estaHabilitada')->once()->andReturn(true);
        $buscador->shouldReceive('buscar')->once()->andThrow(new \RuntimeException('timeout'));
        $this->app->instance(BusquedaWebContrato::class, $buscador);

        Http::fake([
            '*/chat/completions' => Http::response(
                "data: {\"choices\":[{\"delta\":{\"content\":\"No pude verificar internet en este momento.\"}}]}\n\ndata: [DONE]\n\n",
                200,
                ['Content-Type' => 'text/event-stream'],
            ),
        ]);

        $cuerpo = $this->actingAs($usuario, 'api')
            ->post("/api/conversaciones/{$conversacion->id}/mensajes", [
                'contenido'  => '¿Última versión de Laravel?',
                'buscar_web' => true,
            ])
            ->streamedContent();

        $this->assertStringContainsString('event: fuentes', $cuerpo);
        $this->assertStringContainsString('"error":true', $cuerpo);
        $this->assertStringContainsString('event: fin', $cuerpo);
    }
}
