<?php

namespace App\Integrations\ProxyIa;

use App\Exceptions\ApiException;
use App\Integrations\ProxyIa\Dto\FragmentoDto;
use App\Integrations\ProxyIa\Dto\LlamadaHerramientaDto;
use App\Integrations\ProxyIa\Dto\ModeloDto;
use App\Integrations\ProxyIa\Dto\RespuestaAgenteDto;
use App\Integrations\ProxyIa\Dto\UsoDto;
use Generator;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Psr\Http\Message\StreamInterface;
use Throwable;

/**
 * Cliente HTTP del proxy institucional (gateway compatible con OpenAI).
 *
 * Único lugar del backend que conoce la URL y la API key del proveedor.
 * No contiene reglas de negocio: valida transporte y traduce la respuesta a DTOs.
 */
class ProxyIaCliente implements ProxyIaContrato
{
    private ?string $ultimoIdPeticion = null;

    public function __construct(
        private readonly string $baseUrl,
        private readonly string $apiKey,
        private readonly int $connectTimeout,
        private readonly int $streamTimeout,
    ) {}

    /**
     * @return array<int, ModeloDto>
     */
    public function listarModelos(?string $claveVirtual = null): array
    {
        try {
            $respuesta = Http::withToken($claveVirtual ?? $this->apiKey)
                ->acceptJson()
                ->connectTimeout($this->connectTimeout)
                ->timeout($this->connectTimeout * 3)
                ->get($this->url('/models'));
        } catch (ConnectionException $e) {
            throw $this->errorDeConexion($e);
        }

        $this->ultimoIdPeticion = $this->extraerIdPeticion($respuesta);

        if ($respuesta->failed()) {
            throw $this->errorDeRespuesta($respuesta->status());
        }

        $datos = $respuesta->json('data');

        if (! is_array($datos)) {
            throw new ApiException('El proveedor de modelos devolvió una respuesta inesperada', 502, 'PROXY_RESPUESTA_INVALIDA');
        }

        return array_values(array_filter(
            array_map(static fn (array $m) => ModeloDto::desdeRespuesta($m), $datos),
            static fn (ModeloDto $m) => $m->clave !== '',
        ));
    }

    /**
     * @param  array<int, array{role: string, content: string}>  $mensajes
     * @return Generator<int, FragmentoDto>
     */
    public function generarStream(
        string $claveModelo,
        array $mensajes,
        float $temperatura,
        ?int $maxTokens = null,
        ?string $claveVirtual = null,
    ): Generator {
        $cuerpo = [
            'model'          => $claveModelo,
            'messages'       => $mensajes,
            'temperature'    => $temperatura,
            'stream'         => true,
            // Pide el conteo de tokens en el último fragmento del stream
            'stream_options' => ['include_usage' => true],
        ];

        if ($maxTokens !== null) {
            $cuerpo['max_tokens'] = $maxTokens;
        }

        try {
            $respuesta = Http::withToken($claveVirtual ?? $this->apiKey)
                ->withOptions(['stream' => true])
                ->connectTimeout($this->connectTimeout)
                ->timeout($this->streamTimeout)
                ->post($this->url('/chat/completions'), $cuerpo);
        } catch (ConnectionException $e) {
            throw $this->errorDeConexion($e);
        }

        $this->ultimoIdPeticion = $this->extraerIdPeticion($respuesta);

        if ($respuesta->failed()) {
            throw $this->errorDeRespuesta($respuesta->status());
        }

        yield from $this->leerSse($respuesta->toPsrResponse()->getBody());
    }

    /**
     * @param  array<int, array<string, mixed>>  $mensajes
     * @param  array<int, array<string, mixed>>  $herramientas
     */
    public function completarConHerramientas(
        string $claveModelo,
        array $mensajes,
        array $herramientas,
        float $temperatura,
        ?int $maxTokens = null,
        ?string $claveVirtual = null,
    ): RespuestaAgenteDto {
        $cuerpo = [
            'model'       => $claveModelo,
            'messages'    => $mensajes,
            'temperature' => $temperatura,
            'stream'      => false,
        ];

        if ($herramientas !== []) {
            $cuerpo['tools'] = $herramientas;
            $cuerpo['tool_choice'] = 'auto';
        }

        if ($maxTokens !== null) {
            $cuerpo['max_tokens'] = $maxTokens;
        }

        try {
            $respuesta = Http::withToken($claveVirtual ?? $this->apiKey)
                ->acceptJson()
                ->connectTimeout($this->connectTimeout)
                ->timeout($this->streamTimeout)
                ->post($this->url('/chat/completions'), $cuerpo);
        } catch (ConnectionException $e) {
            throw $this->errorDeConexion($e);
        }

        $this->ultimoIdPeticion = $this->extraerIdPeticion($respuesta);

        if ($respuesta->failed()) {
            throw $this->errorDeRespuesta($respuesta->status());
        }

        $datos = $respuesta->json();

        if (! is_array($datos)) {
            throw new ApiException('El proveedor de IA devolvió una respuesta inesperada', 502, 'PROXY_RESPUESTA_INVALIDA');
        }

        $mensaje = is_array($datos['choices'][0]['message'] ?? null) ? $datos['choices'][0]['message'] : [];
        $contenido = is_string($mensaje['content'] ?? null) ? $mensaje['content'] : '';
        $llamadas = [];

        if (is_array($mensaje['tool_calls'] ?? null)) {
            foreach ($mensaje['tool_calls'] as $indice => $item) {
                if (! is_array($item)) {
                    continue;
                }

                $funcion = is_array($item['function'] ?? null) ? $item['function'] : [];
                $nombre = is_string($funcion['name'] ?? null) ? trim($funcion['name']) : '';

                if ($nombre === '') {
                    continue;
                }

                $rawArgs = $funcion['arguments'] ?? '{}';
                $argumentos = is_array($rawArgs)
                    ? $rawArgs
                    : (is_string($rawArgs) ? json_decode($rawArgs, true) : []);

                if (! is_array($argumentos)) {
                    $argumentos = [];
                }

                $id = is_string($item['id'] ?? null) && trim($item['id']) !== ''
                    ? trim($item['id'])
                    : 'call_' . ($indice + 1);

                $llamadas[] = new LlamadaHerramientaDto($id, $nombre, $argumentos);
            }
        }

        $uso = isset($datos['usage']) && is_array($datos['usage'])
            ? UsoDto::desdeRespuesta($datos['usage'])
            : null;

        return new RespuestaAgenteDto(
            contenido: $contenido,
            llamadas: $llamadas,
            uso: $uso,
            idPeticion: $this->ultimoIdPeticion,
        );
    }

    public function ultimoIdPeticion(): ?string
    {
        return $this->ultimoIdPeticion;
    }

    /**
     * Lee el cuerpo SSE del proveedor y emite un FragmentoDto por delta.
     *
     * El formato es `data: {json}\n\n`, terminado por `data: [DONE]`. Se acumula
     * en un búfer porque un chunk de red puede cortar un evento a la mitad.
     *
     * @return Generator<int, FragmentoDto>
     */
    private function leerSse(StreamInterface $cuerpo): Generator
    {
        $buffer = '';
        $uso    = null;

        while (! $cuerpo->eof()) {
            $buffer .= $cuerpo->read(8192);

            while (($corte = strpos($buffer, "\n\n")) !== false) {
                $evento = substr($buffer, 0, $corte);
                $buffer = substr($buffer, $corte + 2);

                foreach (explode("\n", $evento) as $linea) {
                    if (! str_starts_with($linea, 'data:')) {
                        continue;
                    }

                    $json = trim(substr($linea, 5));

                    if ($json === '' || $json === '[DONE]') {
                        continue;
                    }

                    $datos = json_decode($json, true);

                    if (! is_array($datos)) {
                        // Un evento ilegible no debe tumbar la generación completa
                        Log::warning('Fragmento SSE ilegible del proxy de IA', ['fragmento' => $json]);

                        continue;
                    }

                    if (isset($datos['usage']) && is_array($datos['usage'])) {
                        $uso = UsoDto::desdeRespuesta($datos['usage']);
                    }

                    $texto = $datos['choices'][0]['delta']['content'] ?? null;

                    if (is_string($texto) && $texto !== '') {
                        yield FragmentoDto::texto($texto);
                    }
                }
            }
        }

        yield FragmentoDto::fin($uso);
    }

    private function extraerIdPeticion(Response $respuesta): ?string
    {
        return $respuesta->header('x-litellm-call-id')
            ?: ($respuesta->header('x-request-id') ?: null);
    }

    private function url(string $ruta): string
    {
        return rtrim($this->baseUrl, '/') . $ruta;
    }

    private function errorDeConexion(Throwable $e): ApiException
    {
        Log::warning('No se pudo conectar con el proxy de IA', ['error' => $e->getMessage()]);

        return new ApiException('El servicio de IA no respondió a tiempo', 504, 'PROXY_TIMEOUT');
    }

    /**
     * Traduce el estado del proveedor al contrato de error de la API.
     * El 429 no se reintenta aquí: lo decide el Service, que conoce el caso de uso.
     */
    private function errorDeRespuesta(int $status): ApiException
    {
        return match (true) {
            $status === 429 => new ApiException('El servicio de IA está saturado, intenta de nuevo en unos segundos', 503, 'PROXY_SATURADO'),
            $status === 401,
            $status === 403 => new ApiException('El servicio de IA rechazó las credenciales de la plataforma', 502, 'PROXY_NO_AUTORIZADO'),
            $status >= 500  => new ApiException('El servicio de IA no está disponible', 502, 'PROXY_NO_DISPONIBLE'),
            default         => new ApiException('El servicio de IA rechazó la petición', 502, 'PROXY_PETICION_RECHAZADA'),
        };
    }
}
