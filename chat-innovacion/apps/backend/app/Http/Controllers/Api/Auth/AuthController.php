<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegistroRequest;
use App\Http\Requests\Auth\SolicitarCodigoRequest;
use App\Http\Requests\Auth\VerificarCodigoRequest;
use App\Services\Auth\CodigoAccesoService;
use App\Services\Auth\AuthService;
use Illuminate\Http\JsonResponse;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuthService $authService
    ) {}

    public function login(LoginRequest $request): JsonResponse
    {
        $result = $this->authService->login($request->validated());

        return response()->json([
            'message' => 'Login exitoso.',
            'data'    => $result,
        ]);
    }

    /**
     * Registro público. La cuenta queda pendiente de aprobación; no se envía
     * código de acceso hasta que un usuario autorizado la apruebe y active.
     */
    public function registro(RegistroRequest $request): JsonResponse
    {
        /** @var array{nombre: string, email: string} $datos */
        $datos = $request->validated();

        $this->authService->registrar($datos);

        return response()->json([
            'message' => 'Solicitud enviada. Un administrador revisará tu registro y recibirás un correo cuando tu cuenta esté activada.',
        ], 201);
    }

    /**
     * Envía un código al correo. Responde igual exista o no la cuenta.
     */
    public function solicitarCodigo(SolicitarCodigoRequest $request, CodigoAccesoService $codigos): JsonResponse
    {
        $codigos->solicitar((string) $request->validated('email'), $request->ip());

        return response()->json([
            'message' => 'Si ese correo tiene una cuenta, le enviamos un código.',
        ]);
    }

    /**
     * Valida el código y abre la sesión.
     */
    public function verificarCodigo(VerificarCodigoRequest $request, CodigoAccesoService $codigos): JsonResponse
    {
        $result = $codigos->verificar(
            (string) $request->validated('email'),
            (string) $request->validated('codigo'),
        );

        return response()->json([
            'message' => 'Sesión iniciada.',
            'data'    => $result,
        ]);
    }

    public function logout(): JsonResponse
    {
        $this->authService->logout();

        return response()->json([
            'message' => 'Sesión cerrada correctamente.',
        ]);
    }

    public function refresh(): JsonResponse
    {
        $token = $this->authService->refresh();

        return response()->json([
            'message' => 'Token renovado correctamente.',
            'data'    => ['token' => $token],
        ]);
    }
}
