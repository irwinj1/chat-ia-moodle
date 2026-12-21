<?php

namespace App\Integrations\BusquedaWeb;

use App\Exceptions\ApiException;
use App\Integrations\BusquedaWeb\Dto\ResultadoBusquedaWebDto;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Cliente HTTP de búsqueda web para el chat y el motor de agentes.
 *
 * Soporta SearXNG (self-hosted en ollama-litellm), LiteLLM `/search`,
 * Tavily, Brave Search y respaldo con DuckDuckGo HTML.
 */
class BusquedaWebCliente implements BusquedaWebContrato
{
    public function __construct(
        private readonly bool $habilitada,
        private readonly string $proveedor,
        private readonly string $proveedorRespaldo,
        private readonly string $searxngUrl,
        private readonly string $litellmBaseUrl,
        private readonly string $litellmApiKey,
        private readonly string $litellmSearchTool,
        private readonly string $tavilyApiKey,
        private readonly string $braveApiKey,
        private readonly int $timeout,
        private readonly int $maxResultados,
        private readonly int $maxCaracteresResumen,
    ) {}

    public function estaHabilitada(): bool
    {
        return $this->habilitada;
    }

    /**
     * @return array<int, ResultadoBusquedaWebDto>
     */
    public function buscar(string $consulta, int $limite = 5): array
    {
        if (! $this->habilitada) {
            throw new ApiException('La búsqueda en internet está deshabilitada en este entorno', 503, 'BUSQUEDA_WEB_DESHABILITADA');
        }

        $consultaLimpia = trim(preg_replace('/\s+/u', ' ', $consulta) ?? '');

        if ($consultaLimpia === '') {
            throw new ApiException('La consulta de búsqueda no puede estar vacía', 422, 'BUSQUEDA_WEB_CONSULTA_VACIA');
        }

        $tope = max(1, min($limite, $this->maxResultados, 10));
        $primario = strtolower(trim($this->proveedor));
        $respaldo = strtolower(trim($this->proveedorRespaldo));

        $errorPrimario = null;

        try {
            $resultados = $this->ejecutarProveedor($primario, $consultaLimpia, $tope);

            if ($resultados !== []) {
                return $resultados;
            }
        } catch (Throwable $e) {
            $errorPrimario = $e;
            Log::warning('Fallo el proveedor primario de búsqueda web', [
                'proveedor' => $primario,
                'error'     => $e->getMessage(),
            ]);
        }

        if ($respaldo !== '' && $respaldo !== 'none' && $respaldo !== $primario) {
            try {
                return $this->ejecutarProveedor($respaldo, $consultaLimpia, $tope);
            } catch (Throwable $e) {
                Log::warning('Fallo el proveedor de respaldo de búsqueda web', [
                    'proveedor' => $respaldo,
                    'error'     => $e->getMessage(),
                ]);

                throw $this->normalizarError($e);
            }
        }

        if ($errorPrimario !== null) {
            throw $this->normalizarError($errorPrimario);
        }

        return [];
    }

    /**
     * @return array<int, ResultadoBusquedaWebDto>
     */
    private function ejecutarProveedor(string $proveedor, string $consulta, int $limite): array
    {
        return match ($proveedor) {
            'searxng'    => $this->buscarEnSearxng($consulta, $limite),
            'litellm'    => $this->buscarEnLiteLlm($consulta, $limite),
            'tavily'     => $this->buscarEnTavily($consulta, $limite),
            'brave'      => $this->buscarEnBrave($consulta, $limite),
            'duckduckgo' => $this->buscarEnDuckDuckGo($consulta, $limite),
            default      => throw new ApiException('El proveedor de búsqueda web configurado no es válido', 500, 'BUSQUEDA_WEB_PROVEEDOR_INVALIDO'),
        };
    }

    /**
     * @return array<int, ResultadoBusquedaWebDto>
     */
    private function buscarEnSearxng(string $consulta, int $limite): array
    {
        if (trim($this->searxngUrl) === '') {
            throw new ApiException('No hay una URL configurada para SearXNG', 503, 'BUSQUEDA_WEB_NO_CONFIGURADA');
        }

        $url = rtrim($this->searxngUrl, '/') . '/search';

        try {
            $respuesta = Http::acceptJson()
                ->withHeaders(['User-Agent' => 'ChatInnovacion/1.0'])
                ->connectTimeout(min(5, $this->timeout))
                ->timeout($this->timeout)
                ->get($url, [
                    'q'        => $consulta,
                    'format'   => 'json',
                    'language' => 'es',
                ]);
        } catch (ConnectionException) {
            throw new ApiException('No se pudo conectar con el buscador SearXNG', 502, 'BUSQUEDA_WEB_NO_DISPONIBLE');
        }

        if ($respuesta->failed()) {
            throw new ApiException('El buscador SearXNG devolvió un error', 502, 'BUSQUEDA_WEB_ERROR');
        }

        $datos = $respuesta->json('results');

        if (! is_array($datos)) {
            return [];
        }

        return $this->mapearLista($datos, $limite, static fn (array $item): array => [
            'titulo'       => (string) ($item['title'] ?? ''),
            'url'          => (string) ($item['url'] ?? ''),
            'resumen'      => (string) ($item['content'] ?? ($item['snippet'] ?? '')),
            'publicado_en' => is_string($item['publishedDate'] ?? null) ? $item['publishedDate'] : null,
            'fuente'       => is_string($item['engine'] ?? null) ? $item['engine'] : null,
        ]);
    }

    /**
     * @return array<int, ResultadoBusquedaWebDto>
     */
    private function buscarEnLiteLlm(string $consulta, int $limite): array
    {
        if (trim($this->litellmBaseUrl) === '' || trim($this->litellmSearchTool) === '') {
            throw new ApiException('No hay configuración de búsqueda para LiteLLM', 503, 'BUSQUEDA_WEB_NO_CONFIGURADA');
        }

        $base = preg_replace('#/v1/?$#', '', rtrim($this->litellmBaseUrl, '/')) ?? rtrim($this->litellmBaseUrl, '/');
        $url = $base . '/search/' . rawurlencode($this->litellmSearchTool);

        try {
            $peticion = Http::acceptJson()
                ->connectTimeout(min(5, $this->timeout))
                ->timeout($this->timeout);

            if ($this->litellmApiKey !== '') {
                $peticion = $peticion->withToken($this->litellmApiKey);
            }

            $respuesta = $peticion->post($url, [
                'query'       => $consulta,
                'max_results' => $limite,
            ]);
        } catch (ConnectionException) {
            throw new ApiException('No se pudo conectar con el servicio de búsqueda de LiteLLM', 502, 'BUSQUEDA_WEB_NO_DISPONIBLE');
        }

        if ($respuesta->failed()) {
            throw new ApiException('El servicio de búsqueda de LiteLLM devolvió un error', 502, 'BUSQUEDA_WEB_ERROR');
        }

        $datos = $respuesta->json('results');

        if (! is_array($datos)) {
            return [];
        }

        return $this->mapearLista($datos, $limite, static fn (array $item): array => [
            'titulo'       => (string) ($item['title'] ?? ''),
            'url'          => (string) ($item['url'] ?? ''),
            'resumen'      => (string) ($item['snippet'] ?? ($item['content'] ?? '')),
            'publicado_en' => is_string($item['date'] ?? null) ? $item['date'] : null,
            'fuente'       => 'litellm',
        ]);
    }

    /**
     * @return array<int, ResultadoBusquedaWebDto>
     */
    private function buscarEnTavily(string $consulta, int $limite): array
    {
        if (trim($this->tavilyApiKey) === '') {
            throw new ApiException('No hay clave configurada para Tavily Search', 503, 'BUSQUEDA_WEB_NO_CONFIGURADA');
        }

        try {
            $respuesta = Http::acceptJson()
                ->withToken($this->tavilyApiKey)
                ->connectTimeout(min(5, $this->timeout))
                ->timeout($this->timeout)
                ->post('https://api.tavily.com/search', [
                    'query'        => $consulta,
                    'max_results'  => $limite,
                    'search_depth' => 'basic',
                ]);
        } catch (ConnectionException) {
            throw new ApiException('No se pudo conectar con Tavily Search', 502, 'BUSQUEDA_WEB_NO_DISPONIBLE');
        }

        if ($respuesta->failed()) {
            throw new ApiException('Tavily Search devolvió un error', 502, 'BUSQUEDA_WEB_ERROR');
        }

        $datos = $respuesta->json('results');

        if (! is_array($datos)) {
            return [];
        }

        return $this->mapearLista($datos, $limite, static fn (array $item): array => [
            'titulo'       => (string) ($item['title'] ?? ''),
            'url'          => (string) ($item['url'] ?? ''),
            'resumen'      => (string) ($item['content'] ?? ''),
            'publicado_en' => is_string($item['published_date'] ?? null) ? $item['published_date'] : null,
            'fuente'       => 'tavily',
        ]);
    }

    /**
     * @return array<int, ResultadoBusquedaWebDto>
     */
    private function buscarEnBrave(string $consulta, int $limite): array
    {
        if (trim($this->braveApiKey) === '') {
            throw new ApiException('No hay clave configurada para Brave Search', 503, 'BUSQUEDA_WEB_NO_CONFIGURADA');
        }

        try {
            $respuesta = Http::acceptJson()
                ->withHeaders(['X-Subscription-Token' => $this->braveApiKey])
                ->connectTimeout(min(5, $this->timeout))
                ->timeout($this->timeout)
                ->get('https://api.search.brave.com/res/v1/web/search', [
                    'q'     => $consulta,
                    'count' => $limite,
                ]);
        } catch (ConnectionException) {
            throw new ApiException('No se pudo conectar con Brave Search', 502, 'BUSQUEDA_WEB_NO_DISPONIBLE');
        }

        if ($respuesta->failed()) {
            throw new ApiException('Brave Search devolvió un error', 502, 'BUSQUEDA_WEB_ERROR');
        }

        $datos = $respuesta->json('web.results');

        if (! is_array($datos)) {
            return [];
        }

        return $this->mapearLista($datos, $limite, static fn (array $item): array => [
            'titulo'       => (string) ($item['title'] ?? ''),
            'url'          => (string) ($item['url'] ?? ''),
            'resumen'      => (string) ($item['description'] ?? ''),
            'publicado_en' => is_string($item['age'] ?? null) ? $item['age'] : null,
            'fuente'       => 'brave',
        ]);
    }

    /**
     * Respaldo sin API keys basado en la versión HTML liviana de DuckDuckGo.
     *
     * @return array<int, ResultadoBusquedaWebDto>
     */
    private function buscarEnDuckDuckGo(string $consulta, int $limite): array
    {
        try {
            $respuesta = Http::withHeaders([
                'User-Agent'      => 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0 Safari/537.36',
                'Accept-Language' => 'es-ES,es;q=0.9,en;q=0.8',
            ])
                ->connectTimeout(min(5, $this->timeout))
                ->timeout($this->timeout)
                ->get('https://html.duckduckgo.com/html/', ['q' => $consulta]);
        } catch (ConnectionException) {
            throw new ApiException('No se pudo conectar con el buscador web', 502, 'BUSQUEDA_WEB_NO_DISPONIBLE');
        }

        if ($respuesta->failed() || $respuesta->status() === 202) {
            throw new ApiException('El buscador web de respaldo rechazó la consulta temporalmente', 502, 'BUSQUEDA_WEB_ERROR');
        }

        $html = $respuesta->body();

        if (trim($html) === '') {
            return [];
        }

        if (str_contains(strtolower($html), 'anomaly-modal') || str_contains(strtolower($html), 'bots use duckduckgo')) {
            throw new ApiException('El buscador web de respaldo solicitó verificación antibot', 502, 'BUSQUEDA_WEB_BLOQUEADA');
        }

        $dom = new DOMDocument();
        $previo = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">' . $html);
        libxml_clear_errors();
        libxml_use_internal_errors($previo);

        $xpath = new DOMXPath($dom);
        $nodos = $xpath->query('//div[contains(concat(" ", normalize-space(@class), " "), " result ")]');

        if ($nodos === false) {
            return [];
        }

        $crudos = [];

        foreach ($nodos as $nodo) {
            if (! $nodo instanceof DOMElement) {
                continue;
            }

            $enlaces = $xpath->query('.//a[contains(@class, "result__a")]', $nodo);
            $enlace = $enlaces !== false ? $enlaces->item(0) : null;

            if (! $enlace instanceof DOMElement) {
                continue;
            }

            $href = $this->extraerUrlDuckDuckGo($enlace->getAttribute('href'));
            $snippets = $xpath->query('.//*[contains(@class, "result__snippet")]', $nodo);
            $snippetNodo = $snippets !== false ? $snippets->item(0) : null;

            $crudos[] = [
                'titulo'       => $enlace->textContent,
                'url'          => $href,
                'resumen'      => $snippetNodo !== null ? $snippetNodo->textContent : '',
                'publicado_en' => null,
                'fuente'       => 'duckduckgo',
            ];
        }

        return $this->mapearLista($crudos, $limite, static fn (array $item): array => $item);
    }

    /**
     * @param  array<int, mixed>  $crudos
     * @param  callable(array<string, mixed>): array{titulo: string, url: string, resumen: string, publicado_en: ?string, fuente: ?string}  $extractor
     * @return array<int, ResultadoBusquedaWebDto>
     */
    private function mapearLista(array $crudos, int $limite, callable $extractor): array
    {
        $resultados = [];
        $vistas = [];

        foreach ($crudos as $item) {
            if (! is_array($item)) {
                continue;
            }

            $extraido = $extractor($item);
            $url = $this->sanearUrl($extraido['url']);

            if ($url === null || isset($vistas[$url])) {
                continue;
            }

            $titulo = $this->limpiarTexto($extraido['titulo'], 200);
            $resumen = $this->limpiarTexto($extraido['resumen'], $this->maxCaracteresResumen);

            if ($titulo === '' && $resumen === '') {
                continue;
            }

            $vistas[$url] = true;
            $resultados[] = new ResultadoBusquedaWebDto(
                titulo: $titulo !== '' ? $titulo : $url,
                url: $url,
                resumen: $resumen,
                publicadoEn: $extraido['publicado_en'] !== null ? $this->limpiarTexto($extraido['publicado_en'], 40) : null,
                fuente: $extraido['fuente'] !== null ? $this->limpiarTexto($extraido['fuente'], 60) : $this->dominioDe($url),
            );

            if (count($resultados) >= $limite) {
                break;
            }
        }

        return $resultados;
    }

    private function extraerUrlDuckDuckGo(string $href): string
    {
        $href = trim($href);

        if (str_starts_with($href, '//')) {
            $href = 'https:' . $href;
        }

        $query = parse_url($href, PHP_URL_QUERY);

        if (is_string($query)) {
            parse_str($query, $params);

            if (is_string($params['uddg'] ?? null) && $params['uddg'] !== '') {
                return $params['uddg'];
            }
        }

        return $href;
    }

    private function sanearUrl(string $url): ?string
    {
        $limpia = trim($url);

        if ($limpia === '' || ! filter_var($limpia, FILTER_VALIDATE_URL)) {
            return null;
        }

        $esquema = strtolower((string) parse_url($limpia, PHP_URL_SCHEME));

        if (! in_array($esquema, ['http', 'https'], true)) {
            return null;
        }

        return Str::limit($limpia, 1000, '');
    }

    private function dominioDe(string $url): ?string
    {
        $host = parse_url($url, PHP_URL_HOST);

        return is_string($host) && $host !== '' ? strtolower($host) : null;
    }

    private function limpiarTexto(string $texto, int $max): string
    {
        $sinEtiquetas = strip_tags($texto);
        $normalizado = trim(preg_replace('/\s+/u', ' ', html_entity_decode($sinEtiquetas, ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');

        return Str::limit($normalizado, max(20, $max));
    }

    private function normalizarError(Throwable $e): ApiException
    {
        if ($e instanceof ApiException) {
            return $e;
        }

        return new ApiException('No se pudo completar la búsqueda en internet', 502, 'BUSQUEDA_WEB_ERROR');
    }
}
