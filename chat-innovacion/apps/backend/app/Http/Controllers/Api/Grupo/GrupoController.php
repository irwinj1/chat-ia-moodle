<?php

namespace App\Http\Controllers\Api\Grupo;

use App\Http\Controllers\Controller;
use App\Http\Requests\Grupo\StoreGrupoRequest;
use App\Http\Requests\Grupo\SyncGrupoAgentesRequest;
use App\Http\Requests\Grupo\SyncGrupoUsuariosRequest;
use App\Http\Requests\Grupo\SyncUsuarioGruposRequest;
use App\Http\Requests\Grupo\UpdateGrupoRequest;
use App\Http\Resources\Grupo\GrupoResource;
use App\Services\Grupo\GrupoService;
use Illuminate\Http\JsonResponse;

class GrupoController extends Controller
{
    public function __construct(
        private readonly GrupoService $grupoService,
    ) {}

    public function index(): JsonResponse
    {
        $grupos = $this->grupoService->listar();

        return response()->json([
            'data'  => GrupoResource::collection($grupos),
            'total' => $grupos->count(),
        ]);
    }

    public function store(StoreGrupoRequest $request): JsonResponse
    {
        $grupo = $this->grupoService->crear($request->validated());

        return response()->json([
            'message' => 'Grupo creado correctamente',
            'data'    => new GrupoResource($grupo),
        ], 201);
    }

    public function update(UpdateGrupoRequest $request, int $grupo): JsonResponse
    {
        $actualizado = $this->grupoService->actualizar($grupo, $request->validated());

        return response()->json([
            'message' => 'Grupo actualizado correctamente',
            'data'    => new GrupoResource($actualizado),
        ]);
    }

    public function destroy(int $grupo): JsonResponse
    {
        $this->grupoService->eliminar($grupo);

        return response()->json([
            'message' => 'Grupo eliminado correctamente',
        ]);
    }

    public function sincronizarAgentes(SyncGrupoAgentesRequest $request, int $grupo): JsonResponse
    {
        $actualizado = $this->grupoService->sincronizarAgentes(
            $grupo,
            $request->validated('agente_ids'),
        );

        return response()->json([
            'message' => 'Agentes del grupo actualizados correctamente',
            'data'    => new GrupoResource($actualizado),
        ]);
    }

    public function sincronizarUsuarios(SyncGrupoUsuariosRequest $request, int $grupo): JsonResponse
    {
        $actualizado = $this->grupoService->sincronizarUsuarios(
            $grupo,
            $request->validated('usuario_ids'),
        );

        return response()->json([
            'message' => 'Usuarios del grupo actualizados correctamente',
            'data'    => new GrupoResource($actualizado),
        ]);
    }

    public function gruposDeUsuario(int $usuario): JsonResponse
    {
        $grupos = $this->grupoService->gruposDeUsuario($usuario);

        return response()->json([
            'data'  => GrupoResource::collection($grupos),
            'total' => $grupos->count(),
        ]);
    }

    public function sincronizarGruposDeUsuario(SyncUsuarioGruposRequest $request, int $usuario): JsonResponse
    {
        $grupos = $this->grupoService->sincronizarGruposDeUsuario(
            $usuario,
            $request->validated('grupo_ids'),
        );

        return response()->json([
            'message' => 'Grupos del usuario actualizados correctamente',
            'data'    => GrupoResource::collection($grupos),
            'total'   => $grupos->count(),
        ]);
    }
}
