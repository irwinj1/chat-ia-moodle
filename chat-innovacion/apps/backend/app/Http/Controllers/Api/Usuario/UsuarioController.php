<?php

namespace App\Http\Controllers\Api\Usuario;

use App\Http\Controllers\Controller;
use App\Http\Requests\Usuario\AprobarSolicitudUsuarioRequest;
use App\Http\Requests\Usuario\IndexUsuarioRequest;
use App\Http\Requests\Usuario\RechazarSolicitudUsuarioRequest;
use App\Http\Requests\Usuario\StoreUsuarioRequest;
use App\Http\Requests\Usuario\UpdateUsuarioRequest;
use App\Http\Resources\Usuario\UsuarioResource;
use App\Services\Usuario\UsuarioService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UsuarioController extends Controller
{
    public function __construct(
        private readonly UsuarioService $usuarioService
    ) {}

    public function index(IndexUsuarioRequest $request): JsonResponse
    {
        $result = $this->usuarioService->paginar(
            page: (int) $request->validated('page', 1),
            perPage: (int) $request->validated('per_page', 10),
            search: (string) $request->validated('search', ''),
            estadoRegistro: $request->validated('estado_registro'),
        );

        return response()->json([
            'data'  => UsuarioResource::collection($result['data']),
            'total' => $result['total'],
        ]);
    }

    public function show(int $id): JsonResponse
    {
        $usuario = $this->usuarioService->encontrar($id);

        return response()->json([
            'data' => new UsuarioResource($usuario),
        ]);
    }

    public function store(StoreUsuarioRequest $request): JsonResponse
    {
        $this->usuarioService->crear($request->validated(), (int) $request->user()->id);

        return response()->json([
            'message' => 'Usuario creado correctamente.',
        ], 201);
    }

    public function update(UpdateUsuarioRequest $request, int $id): JsonResponse
    {
        $this->usuarioService->actualizar($id, $request->validated(), (int) $request->user()->id);

        return response()->json([
            'message' => 'Usuario actualizado correctamente.',
        ]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $this->usuarioService->eliminar($id, (int) $request->user()->id);

        return response()->json([
            'message' => 'Usuario eliminado correctamente.',
        ]);
    }

    public function aprobar(AprobarSolicitudUsuarioRequest $request, int $usuario): JsonResponse
    {
        $aprobado = $this->usuarioService->aprobarSolicitud(
            $usuario,
            (int) $request->user()->id,
            $request->validated(),
        );

        return response()->json([
            'message' => 'Solicitud aprobada y cuenta activada. Se notificó al usuario por correo.',
            'data'    => new UsuarioResource($aprobado),
        ]);
    }

    public function rechazar(RechazarSolicitudUsuarioRequest $request, int $usuario): JsonResponse
    {
        $rechazado = $this->usuarioService->rechazarSolicitud(
            $usuario,
            (int) $request->user()->id,
            $request->validated('motivo'),
        );

        return response()->json([
            'message' => 'Solicitud rechazada correctamente.',
            'data'    => new UsuarioResource($rechazado),
        ]);
    }
}
