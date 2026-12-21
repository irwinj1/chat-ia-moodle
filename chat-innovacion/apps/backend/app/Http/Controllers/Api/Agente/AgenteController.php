<?php

namespace App\Http\Controllers\Api\Agente;

use App\Http\Controllers\Controller;
use App\Http\Requests\Agente\ImportAgenteRequest;
use App\Http\Requests\Agente\StoreAgenteRequest;
use App\Http\Requests\Agente\StoreAgenteVersionRequest;
use App\Http\Requests\Agente\UpdateAgenteEstadoRequest;
use App\Http\Resources\Agente\AgenteAdminResource;
use App\Http\Resources\Agente\AgenteResource;
use App\Http\Resources\Agente\AgenteVersionResource;
use App\Services\Agente\AgenteImportService;
use App\Services\Agente\AgenteService;
use App\Services\Agente\AgenteVersionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AgenteController extends Controller
{
    public function __construct(
        private readonly AgenteService $agenteService,
        private readonly AgenteVersionService $versionService,
        private readonly AgenteImportService $importService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $agentes = $this->agenteService->permitidosPara((int) $request->user()->id);

        return response()->json([
            'data'  => AgenteResource::collection($agentes),
            'total' => $agentes->count(),
        ]);
    }

    public function catalogo(): JsonResponse
    {
        $agentes = $this->agenteService->catalogoCompleto();

        return response()->json([
            'data'  => AgenteAdminResource::collection($agentes),
            'total' => $agentes->count(),
        ]);
    }

    public function store(StoreAgenteRequest $request): JsonResponse
    {
        $agente = $this->agenteService->crear(
            $request->validated(),
            (int) $request->user()->id,
        );

        return response()->json([
            'message' => 'Agente creado correctamente',
            'data'    => new AgenteAdminResource($agente),
        ], 201);
    }

    public function importar(ImportAgenteRequest $request): JsonResponse
    {
        $datos = $request->validated();
        $resultado = $this->importService->importarContenido(
            (string) $datos['formato'],
            (string) $datos['contenido'],
            $datos['nombre_archivo'] ?? null,
            [
                'aplicar'   => $datos['aplicar'] ?? true,
                'activar'   => $datos['activar'] ?? false,
                'grupo_ids' => $datos['grupo_ids'] ?? [],
            ],
            (int) $request->user()->id,
        );

        return response()->json([
            'message' => $resultado['status'] === 'applied'
                ? 'Importación de agentes aplicada correctamente'
                : 'Simulación de importación generada correctamente',
            'data' => $resultado,
        ]);
    }

    public function cambiarEstado(UpdateAgenteEstadoRequest $request, int $agente): JsonResponse
    {
        $actualizado = $this->agenteService->actualizarEstado(
            $agente,
            (bool) $request->validated('activo'),
        );

        return response()->json([
            'message' => 'Estado del agente actualizado correctamente',
            'data'    => ['id' => $actualizado->id, 'activo' => $actualizado->activo],
        ]);
    }

    public function versiones(int $agente): JsonResponse
    {
        return response()->json([
            'data' => AgenteVersionResource::collection($this->versionService->listarVersiones($agente)),
        ]);
    }

    public function publicarVersion(StoreAgenteVersionRequest $request, int $agente): JsonResponse
    {
        $version = $this->versionService->publicarSiguiente(
            $agente,
            $request->validated(),
            (int) $request->user()->id,
        );

        return response()->json([
            'message' => 'Versión del agente publicada correctamente',
            'data'    => new AgenteVersionResource($version),
        ], 201);
    }
}

