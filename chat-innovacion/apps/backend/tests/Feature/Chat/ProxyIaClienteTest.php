<?php

namespace Tests\Feature\Chat;

use App\Exceptions\ApiException;
use App\Integrations\ProxyIa\Dto\FragmentoDto;
use App\Integrations\ProxyIa\ProxyIaCliente;
use App\Integrations\ProxyIa\ProxyIaContrato;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Monolog\Handler\TestHandler;
use Monolog\Logger;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Cliente del proxy institucional: transporte y traducción de errores.
 * No toca la base de datos; el HTTP se falsea.
 */
class ProxyIaClienteTest extends TestCase
{
    private const BASE = 'https://proxy.test/v1';

    private function cliente(): ProxyIaCliente
    {
        return new ProxyIaCliente(self::BASE, 'clave-de-prueba', 10, 300);
    }

    /**
     * Arma un cuerpo SSE como el que envía un gateway compatible con OpenAI.
     */
    private function sse(array $eventos): string
    {
        $cuerpo = '';

        foreach ($eventos as $evento) {
            $cuerpo .= 'data: ' . json_encode($evento) . "\n\n";
        }

        return $cuerpo . "data: [DONE]\n\n";
    }

    // ── Listado de modelos ──────────────────────────────────────

    public function test_lista_los_modelos_del_proveedor(): void
    {
        Http::fake([
            self::BASE . '/models' => Http::response([
                'data' => [
                    ['id' => 'openai/gpt-4o', 'owned_by' => 'openai', 'context_window' => 128000],
                    ['id' => 'anthropic/claude-sonnet', 'owned_by' => 'anthropic'],
                ],
            ], 200, ['x-litellm-call-id' => 'req-123']),
        ]);

        $modelos = $this->cliente()->listarModelos();

        $this->assertCount(2, $modelos);
        $this->assertSame('openai/gpt-4o', $modelos[0]->clave);
        $this->assertSame(128000, $modelos[0]->ventanaContexto);
        $this->assertNull($modelos[1]->ventanaContexto);
    }

    public function test_envia_la_api_key_en_el_header_authorization_bearer(): void
    {
        Http::fake([self::BASE . '/models' => Http::response(['data' => []])]);

        $this->cliente()->listarModelos();

        Http::assertSent(fn (Request $r) => $r->hasHeader('Authorization', 'Bearer clave-de-prueba'));
    }

    public function test_descarta_los_modelos_sin_identificador(): void
    {
        Http::fake([
            self::BASE . '/models' => Http::response(['data' => [
                ['id' => 'modelo-valido'],
                ['owned_by' => 'sin-id'],
            ]]),
        ]);

        $modelos = $this->cliente()->listarModelos();

        $this->assertCount(1, $modelos);
        $this->assertSame('modelo-valido', $modelos[0]->clave);
    }

    public function test_guarda_el_id_de_peticion_para_auditoria(): void
    {
        Http::fake([
            self::BASE . '/models' => Http::response(['data' => []], 200, ['x-litellm-call-id' => 'req-abc']),
        ]);

        $cliente = $this->cliente();
        $cliente->listarModelos();

        $this->assertSame('req-abc', $cliente->ultimoIdPeticion());
    }

    public function test_usa_x_request_id_como_respaldo_si_no_viene_x_litellm_call_id(): void
    {
        Http::fake([
            self::BASE . '/models' => Http::response(['data' => []], 200, ['x-request-id' => 'req-fallback-456']),
        ]);

        $cliente = $this->cliente();
        $cliente->listarModelos();

        $this->assertSame('req-fallback-456', $cliente->ultimoIdPeticion());
    }

    public function test_falla_si_la_respuesta_no_trae_data(): void
    {
        Http::fake([self::BASE . '/models' => Http::response(['otra_cosa' => true])]);

        $this->expectException(ApiException::class);
        $this->expectExceptionMessage('El proveedor de modelos devolvió una respuesta inesperada');

        $this->cliente()->listarModelos();
    }

    // ── Traducción de errores del proveedor ─────────────────────

    public static function erroresDelProveedor(): array
    {
        return [
            '429 saturado'      => [429, 503, 'PROXY_SATURADO'],
            '401 sin permiso'   => [401, 502, 'PROXY_NO_AUTORIZADO'],
            '403 sin permiso'   => [403, 502, 'PROXY_NO_AUTORIZADO'],
            '500 caído'         => [500, 502, 'PROXY_NO_DISPONIBLE'],
            '503 caído'         => [503, 502, 'PROXY_NO_DISPONIBLE'],
            '400 mal formada'   => [400, 502, 'PROXY_PETICION_RECHAZADA'],
        ];
    }

    #[DataProvider('erroresDelProveedor')]
    public function test_traduce_el_error_del_proveedor(int $statusProveedor, int $statusEsperado, string $codigoEsperado): void
    {
        Http::fake([self::BASE . '/models' => Http::response(['error' => 'x'], $statusProveedor)]);

        try {
            $this->cliente()->listarModelos();
            $this->fail('Se esperaba una ApiException');
        } catch (ApiException $e) {
            $this->assertSame($statusEsperado, $e->status);
            $this->assertSame($codigoEsperado, $e->codigo);
            // Los mensajes de error van sin punto final (AGENTS.md)
            $this->assertStringEndsNotWith('.', $e->getMessage());
        }
    }

    // ── Streaming ───────────────────────────────────────────────

    public function test_emite_un_fragmento_por_cada_delta_de_texto(): void
    {
        Http::fake([
            self::BASE . '/chat/completions' => Http::response($this->sse([
                ['choices' => [['delta' => ['content' => 'Hola']]]],
                ['choices' => [['delta' => ['content' => ' mundo']]]],
            ])),
        ]);

        $fragmentos = iterator_to_array($this->cliente()->generarStream('m', [['role' => 'user', 'content' => 'hola']], 0.7));

        $this->assertCount(3, $fragmentos); // dos de texto + el de fin
        $this->assertSame('Hola', $fragmentos[0]->texto);
        $this->assertSame(' mundo', $fragmentos[1]->texto);
        $this->assertTrue($fragmentos[2]->fin);
    }

    public function test_el_fragmento_final_trae_el_consumo_de_tokens(): void
    {
        Http::fake([
            self::BASE . '/chat/completions' => Http::response($this->sse([
                ['choices' => [['delta' => ['content' => 'Hola']]]],
                ['choices' => [], 'usage' => ['prompt_tokens' => 12, 'completion_tokens' => 34]],
            ])),
        ]);

        $fragmentos = iterator_to_array($this->cliente()->generarStream('m', [], 0.7));
        $final = end($fragmentos);

        $this->assertTrue($final->fin);
        $this->assertSame(12, $final->uso->tokensPrompt);
        $this->assertSame(34, $final->uso->tokensRespuesta);
    }

    public function test_pide_el_conteo_de_tokens_y_el_modo_stream(): void
    {
        Http::fake([self::BASE . '/chat/completions' => Http::response($this->sse([]))]);

        iterator_to_array($this->cliente()->generarStream('openai/gpt-4o', [['role' => 'user', 'content' => 'hola']], 0.5, 1000));

        Http::assertSent(function (Request $r) {
            return $r['model'] === 'openai/gpt-4o'
                && $r['stream'] === true
                && $r['stream_options']['include_usage'] === true
                && $r['temperature'] === 0.5
                && $r['max_tokens'] === 1000;
        });
    }

    public function test_permite_enviar_una_virtual_key_especifica_para_el_docente(): void
    {
        Http::fake([self::BASE . '/chat/completions' => Http::response($this->sse([]))]);

        iterator_to_array($this->cliente()->generarStream(
            'ollama/qwen3:8b',
            [],
            0.7,
            null,
            'sk-docente-123',
        ));

        Http::assertSent(fn (Request $r) => $r->hasHeader('Authorization', 'Bearer sk-docente-123'));
    }

    public function test_omite_max_tokens_cuando_no_se_indica(): void
    {
        Http::fake([self::BASE . '/chat/completions' => Http::response($this->sse([]))]);

        iterator_to_array($this->cliente()->generarStream('m', [], 0.7));

        Http::assertSent(fn (Request $r) => ! array_key_exists('max_tokens', $r->data()));
    }

    public function test_ignora_los_deltas_vacios_y_el_marcador_done(): void
    {
        Http::fake([
            self::BASE . '/chat/completions' => Http::response($this->sse([
                ['choices' => [['delta' => []]]],
                ['choices' => [['delta' => ['content' => '']]]],
                ['choices' => [['delta' => ['content' => 'texto']]]],
            ])),
        ]);

        $fragmentos = iterator_to_array($this->cliente()->generarStream('m', [], 0.7));
        $texto = array_filter($fragmentos, fn (FragmentoDto $f) => ! $f->fin);

        $this->assertCount(1, $texto);
    }

    public function test_un_evento_ilegible_no_corta_la_generacion(): void
    {
        // El cliente registra el evento ilegible; el log se intercepta con un
        // canal en memoria para que el test no dependa de storage/logs
        $registro = new Logger('test');
        $handler  = new TestHandler();
        $registro->pushHandler($handler);
        Log::swap($registro);

        Http::fake([
            self::BASE . '/chat/completions' => Http::response(
                "data: {esto no es json}\n\ndata: " . json_encode(['choices' => [['delta' => ['content' => 'sigue']]]]) . "\n\ndata: [DONE]\n\n"
            ),
        ]);

        $fragmentos = iterator_to_array($this->cliente()->generarStream('m', [], 0.7));

        $this->assertSame('sigue', $fragmentos[0]->texto);
        $this->assertTrue(end($fragmentos)->fin);
        $this->assertTrue($handler->hasWarningThatContains('Fragmento SSE ilegible'));
    }

    public function test_el_contrato_resuelve_al_cliente_http(): void
    {
        config(['services.proxy_ia.base_url' => self::BASE, 'services.proxy_ia.api_key' => 'k']);

        $this->assertInstanceOf(ProxyIaCliente::class, app(ProxyIaContrato::class));
    }
}
