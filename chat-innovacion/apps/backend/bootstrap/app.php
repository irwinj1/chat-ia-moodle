<?php

use App\Exceptions\ApiException;
use App\Exceptions\ApiExceptionHandler;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // CORS — permite el frontend Vue en desarrollo
        $middleware->trustHosts(at: ['localhost']);

        $middleware->api(prepend: [
            \Illuminate\Http\Middleware\HandleCors::class,
        ]);

        $middleware->alias([
            'permiso' => \App\Http\Middleware\TienePermiso::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Errores esperados: se informan al usuario, no se registran en el log
        $exceptions->dontReport([ApiException::class]);

        // Contexto adicional en el log de errores 5xx
        // (tolerante a fallos: si el guard aún no está disponible, no debe ocultar el error original)
        $exceptions->context(function () {
            try {
                return ['usuario_id' => auth('api')->id()];
            } catch (Throwable) {
                return [];
            }
        });

        // Barrera central: toda la API responde con el contrato de error estándar
        $exceptions->render(fn (Throwable $e, Request $request) => ApiExceptionHandler::render($e, $request));
    })->create();
