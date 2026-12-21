<?php

namespace App\Exceptions;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Throwable;
use Tymon\JWTAuth\Exceptions\JWTException;

/**
 * Barrera central de errores de la API (ADR-019).
 *
 * Contrato: { status, codigo, message, errors?, details? }
 * - Los mensajes de excepciones del framework/infraestructura nunca se envían al cliente.
 * - Solo ApiException (y sus hijas) exponen su propio mensaje.
 * - details solo se incluye con APP_DEBUG=true.
 */
class ApiExceptionHandler
{
    public static function render(Throwable $e, Request $request): ?JsonResponse
    {
        if (! ($request->is('api/*') || $request->expectsJson())) {
            return null;
        }

        // Respuesta ya construida explícitamente (p. ej. por el framework): se respeta
        if ($e instanceof HttpResponseException) {
            return null;
        }

        if ($e instanceof ValidationException) {
            $errors = $e->errors();

            return self::respuesta($e, 422, 'VALIDACION', collect($errors)->flatten()->first() ?? 'Los datos enviados no son válidos', $errors);
        }

        [$status, $codigo, $message] = self::clasificar($e);

        return self::respuesta($e, $status, $codigo, $message);
    }

    /**
     * @return array{0: int, 1: string, 2: string}
     */
    private static function clasificar(Throwable $e): array
    {
        return match (true) {
            $e instanceof ApiException => [$e->status, $e->codigo, $e->getMessage()],
            $e instanceof AuthenticationException,
            $e instanceof JWTException => [401, 'NO_AUTENTICADO', 'No autenticado'],
            $e instanceof AuthorizationException,
            $e instanceof AccessDeniedHttpException => [403, 'SIN_PERMISO', 'No tiene permisos para realizar esta acción'],
            $e instanceof NotFoundHttpException => [404, 'NO_ENCONTRADO', 'Recurso no encontrado'],
            $e instanceof MethodNotAllowedHttpException => [405, 'METODO_NO_PERMITIDO', 'Método HTTP no permitido'],
            $e instanceof ThrottleRequestsException,
            $e instanceof TooManyRequestsHttpException => [429, 'DEMASIADAS_SOLICITUDES', 'Demasiadas solicitudes. Intente más tarde'],
            $e instanceof HttpExceptionInterface && $e->getStatusCode() < 500 => [$e->getStatusCode(), 'SOLICITUD_INVALIDA', 'La solicitud no es válida'],
            default => [500, 'ERROR_INTERNO', 'Ha ocurrido un error interno. Intente más tarde'],
        };
    }

    private static function respuesta(Throwable $e, int $status, string $codigo, string $message, ?array $errors = null): JsonResponse
    {
        $payload = [
            'status'  => $status,
            'codigo'  => $codigo,
            'message' => $message,
        ];

        if ($errors !== null) {
            $payload['errors'] = $errors;
        }

        if (config('app.debug')) {
            $payload['details'] = [
                'exception'        => get_class($e),
                'original_message' => $e->getMessage(),
                'file'             => $e->getFile(),
                'line'             => $e->getLine(),
            ];
        }

        return response()->json($payload, $status);
    }
}
