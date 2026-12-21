<?php

namespace App\Http\Controllers\Api\ModeloIa;

use App\Http\Controllers\Controller;
use App\Http\Requests\ModeloIa\AsignarModelosRequest;
use App\Http\Requests\ModeloIa\AsignarModelosRolRequest;
use App\Http\Requests\ModeloIa\UpdateModeloIaRequest;
use App\Http\Resources\ModeloIa\ModeloIaResource;
use App\Services\ModeloIa\ModeloIaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ModeloIaController extends Controller
{
    public function __construct(
        private readonly ModeloIaService $modeloIaService
    ) {}

    /**
     * Modelos que el usuario autenticado puede usar.
     */
    public function index(Request $request): JsonResponse
    {
        $modelos = $this->modeloIaService->permitidosPara((int) $request->user()->id);

        return response()->json([
            'data'  => ModeloIaResource::collection($modelos),
            'total' => $modelos->count(),
        ]);
    }

    /**
     * Catálogo completo, incluidos los modelos inactivos. Solo ADMIN.
     */
    public function catalogo(): JsonResponse
    {
        $modelos = $this->modeloIaService->catalogoCompleto();

        return response()->json([
            'data'  => ModeloIaResource::collection($modelos),
            'total' => $modelos->count(),
        ]);
    }

    /**
     * Habilita, deshabilita o renombra un modelo. Solo ADMIN.
     */
    public function update(UpdateModeloIaRequest $request, int $id): JsonResponse
    {
        $this->modeloIaService->actualizar($id, $request->validated());

        return response()->json([
            'message' => 'Modelo actualizado correctamente.',
        ]);
    }

    /**
     * Sincroniza el catálogo con el proxy. Solo ADMIN.
     */
    public function sincronizar(Request $request): JsonResponse
    {
        $resumen = $this->modeloIaService->sincronizarDesdeProxy($request->boolean('activar'));

        return response()->json([
            'message' => 'Catálogo sincronizado correctamente.',
            'data'    => $resumen,
        ]);
    }

    /**
     * Modelos que recibe todo usuario de un rol. Solo ADMIN.
     */
    public function porRol(string $rol): JsonResponse
    {
        $modelos = $this->modeloIaService->modelosDelRol($rol);

        return response()->json([
            'data'  => ModeloIaResource::collection($modelos),
            'total' => $modelos->count(),
        ]);
    }

    /**
     * Reemplaza el conjunto de modelos de un rol. Solo ADMIN.
     */
    public function asignarARol(AsignarModelosRolRequest $request, string $rol): JsonResponse
    {
        /** @var array<int, int> $ids */
        $ids = $request->validated('modelo_ids');

        $this->modeloIaService->asignarARol($rol, $ids);

        return response()->json([
            'message' => 'Modelos del rol actualizados correctamente.',
        ]);
    }

    /**
     * Modelos asignados a un usuario. Solo ADMIN.
     */
    public function asignados(int $usuario): JsonResponse
    {
        $modelos = $this->modeloIaService->asignadosA($usuario);

        return response()->json([
            'data'  => ModeloIaResource::collection($modelos),
            'total' => $modelos->count(),
        ]);
    }

    /**
     * Reemplaza el conjunto de modelos de un usuario. Solo ADMIN.
     */
    public function asignar(AsignarModelosRequest $request, int $usuario): JsonResponse
    {
        /** @var array<int, int> $ids */
        $ids = $request->validated('modelo_ids');

        $this->modeloIaService->asignar($usuario, $ids);

        return response()->json([
            'message' => 'Modelos asignados correctamente.',
        ]);
    }
}
