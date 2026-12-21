<?php

namespace App\Http\Controllers\Api\Usuario;

use App\Http\Controllers\Controller;
use App\Http\Requests\Usuario\ConfigurarLiteLlmVirtualKeyRequest;
use App\Services\Usuario\UsuarioService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ConfigurarLiteLlmVirtualKeyController extends Controller
{
    public function __construct(
        private readonly UsuarioService $usuarios,
    ) {}

    public function update(ConfigurarLiteLlmVirtualKeyRequest $request, int $usuario): JsonResponse
    {
        $configured = $this->usuarios->configurarLiteLlmVirtualKey(
            $usuario,
            $request->validated('virtual_key'),
            (bool) $request->validated('validar', false),
        );

        return response()->json([
            'data' => ['configured' => $configured],
        ]);
    }

    /**
     * Consulta si el usuario autenticado tiene su propia LiteLLM Virtual Key configurada.
     * Nunca devuelve el valor de la clave.
     */
    public function showOwn(Request $request): JsonResponse
    {
        $configured = $this->usuarios->estadoLiteLlmVirtualKey((int) $request->user()->id);

        return response()->json([
            'data' => [
                'configured' => $configured,
                'required'   => (bool) config('services.proxy_ia.require_user_virtual_key', false),
            ],
        ]);
    }

    /**
     * Permite a cualquier usuario autenticado guardar o revocar su propia LiteLLM Virtual Key.
     */
    public function updateOwn(ConfigurarLiteLlmVirtualKeyRequest $request): JsonResponse
    {
        $configured = $this->usuarios->configurarLiteLlmVirtualKey(
            (int) $request->user()->id,
            $request->validated('virtual_key'),
            (bool) $request->validated('validar', false),
        );

        return response()->json([
            'message' => $configured
                ? 'Tu API key de LiteLLM fue guardada de forma cifrada.'
                : 'Tu API key de LiteLLM fue eliminada.',
            'data' => ['configured' => $configured],
        ]);
    }
}
