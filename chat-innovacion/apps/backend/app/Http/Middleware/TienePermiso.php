<?php

namespace App\Http\Middleware;

use App\Exceptions\ApiException;
use App\Models\MntUsuario;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Verifica que el usuario autenticado posea al menos uno de los permisos requeridos.
 * Un usuario ADMIN siempre pasa; cualquier otro se evalúa contra sus roles y permisos directos.
 */
class TienePermiso
{
    public function handle(Request $request, Closure $next, string ...$permisos): Response
    {
        /** @var MntUsuario|null $usuario */
        $usuario = $request->user();

        if ($usuario === null || ! $usuario->tieneAlgunPermiso($permisos)) {
            throw new ApiException('No tienes permisos para realizar esta acción', 403, 'SIN_PERMISO');
        }

        return $next($request);
    }
}
