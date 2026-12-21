<?php

namespace App\Http\Controllers\Api\Rol;

use App\Http\Controllers\Controller;
use App\Http\Requests\Rol\SincronizarPermisosRolRequest;
use App\Http\Requests\Rol\StoreRolRequest;
use App\Http\Requests\Rol\UpdateRolRequest;
use App\Http\Resources\Rol\PermisoResource;
use App\Http\Resources\Rol\RolResource;
use App\Services\Rol\RolService;
use Illuminate\Http\JsonResponse;

class RolController extends Controller
{
    public function __construct(
        private readonly RolService $rolService,
    ) {}

    public function index(): JsonResponse
    {
        $roles = $this->rolService->listarRoles();

        return response()->json([
            'data'  => RolResource::collection($roles),
            'total' => $roles->count(),
        ]);
    }

    public function permisos(): JsonResponse
    {
        $permisos = $this->rolService->listarPermisos();

        return response()->json([
            'data'  => PermisoResource::collection($permisos),
            'total' => $permisos->count(),
        ]);
    }

    public function store(StoreRolRequest $request): JsonResponse
    {
        $rol = $this->rolService->crear($request->validated());

        return response()->json([
            'message' => 'Rol creado correctamente.',
            'data'    => new RolResource($rol),
        ], 201);
    }

    public function update(UpdateRolRequest $request, int $rol): JsonResponse
    {
        $actualizado = $this->rolService->actualizar($rol, $request->validated());

        return response()->json([
            'message' => 'Rol actualizado correctamente.',
            'data'    => new RolResource($actualizado),
        ]);
    }

    public function destroy(int $rol): JsonResponse
    {
        $this->rolService->eliminar($rol);

        return response()->json([
            'message' => 'Rol eliminado correctamente.',
        ]);
    }

    public function sincronizarPermisos(SincronizarPermisosRolRequest $request, int $rol): JsonResponse
    {
        /** @var array<int, int> $permisoIds */
        $permisoIds = $request->validated('permiso_ids');
        $actualizado = $this->rolService->sincronizarPermisosDeRol($rol, $permisoIds);

        return response()->json([
            'message' => 'Permisos del rol actualizados correctamente.',
            'data'    => new RolResource($actualizado),
        ]);
    }
}
