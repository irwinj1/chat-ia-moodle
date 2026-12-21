<?php

namespace App\Http\Middleware;

use App\Exceptions\ApiException;
use App\Models\MntUsuario;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Restringe una ruta al rol ADMIN.
 *
 * Se aplica sobre rutas que ya pasaron por auth:api, así que el usuario existe.
 */
class EsAdministrador
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var MntUsuario|null $usuario */
        $usuario = $request->user();

        if ($usuario === null || ! $usuario->esAdmin()) {
            throw new ApiException('Esta acción requiere permisos de administrador', 403, 'REQUIERE_ADMIN');
        }

        return $next($request);
    }
}
