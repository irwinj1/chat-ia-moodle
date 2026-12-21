<?php

namespace App\Providers;

use App\Integrations\BusquedaWeb\BusquedaWebCliente;
use App\Integrations\BusquedaWeb\BusquedaWebContrato;
use App\Integrations\Moodle\MoodleCliente;
use App\Integrations\Moodle\MoodleContrato;
use App\Integrations\ProxyIa\ProxyIaCliente;
use App\Integrations\ProxyIa\ProxyIaContrato;
use App\Integrations\Sandbox\SandboxContrato;
use App\Integrations\Sandbox\SandboxHttpCliente;
use Dedoc\Scramble\Scramble;
use Dedoc\Scramble\Support\Generator\OpenApi;
use Dedoc\Scramble\Support\Generator\Operation;
use Dedoc\Scramble\Support\Generator\SecurityScheme;
use Dedoc\Scramble\Support\RouteInfo;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Los Services dependen del contrato; la implementación se resuelve aquí
        $this->app->singleton(ProxyIaContrato::class, function () {
            /** @var array{base_url: string, api_key: string, connect_timeout: int, stream_timeout: int} $config */
            $config = config('services.proxy_ia');

            return new ProxyIaCliente(
                baseUrl: $config['base_url'],
                apiKey: $config['api_key'],
                connectTimeout: $config['connect_timeout'],
                streamTimeout: $config['stream_timeout'],
            );
        });

        $this->app->singleton(MoodleContrato::class, function () {
            /** @var array{connect_timeout: int, timeout: int} $config */
            $config = config('moodle');

            return new MoodleCliente(
                connectTimeout: $config['connect_timeout'],
                timeout: $config['timeout'],
            );
        });

        $this->app->singleton(SandboxContrato::class, function () {
            /** @var array{enabled: bool, base_url: string, token: string, timeout: int} $config */
            $config = config('services.sandbox');

            return new SandboxHttpCliente(
                habilitado: $config['enabled'],
                baseUrl: $config['base_url'],
                token: $config['token'],
                timeout: $config['timeout'],
            );
        });

        $this->app->singleton(BusquedaWebContrato::class, function () {
            /** @var array{enabled: bool, provider: string, fallback_provider: string, searxng_url: string, litellm_tool: string, tavily_api_key: string, brave_api_key: string, timeout: int, max_results: int, max_snippet_chars: int} $config */
            $config = config('services.busqueda_web');
            /** @var array{base_url: string, api_key: string} $proxyConfig */
            $proxyConfig = config('services.proxy_ia');

            return new BusquedaWebCliente(
                habilitada: $config['enabled'],
                proveedor: $config['provider'],
                proveedorRespaldo: $config['fallback_provider'],
                searxngUrl: $config['searxng_url'],
                litellmBaseUrl: $proxyConfig['base_url'],
                litellmApiKey: $proxyConfig['api_key'],
                litellmSearchTool: $config['litellm_tool'],
                tavilyApiKey: $config['tavily_api_key'],
                braveApiKey: $config['brave_api_key'],
                timeout: $config['timeout'],
                maxResultados: $config['max_results'],
                maxCaracteresResumen: $config['max_snippet_chars'],
            );
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configurarDocumentacionApi();
    }

    /**
     * Documentación OpenAPI (Scramble): JWT Bearer en toda la API, excepto las rutas
     * declaradas públicas con ->withoutMiddleware('auth:api').
     */
    private function configurarDocumentacionApi(): void
    {
        Scramble::configure()
            ->withDocumentTransformers(function (OpenApi $openApi) {
                $openApi->secure(SecurityScheme::http('bearer', 'JWT'));
            })
            ->withOperationTransformers(function (Operation $operation, RouteInfo $routeInfo) {
                if (in_array('auth:api', $routeInfo->route->excludedMiddleware(), true)) {
                    $operation->security = [];
                }
            });
    }
}
