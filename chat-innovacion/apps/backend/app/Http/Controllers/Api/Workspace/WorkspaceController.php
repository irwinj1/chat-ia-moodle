<?php

namespace App\Http\Controllers\Api\Workspace;

use App\Http\Controllers\Controller;
use App\Http\Requests\Workspace\GuardarMemoriaAgenteRequest;
use App\Http\Requests\Workspace\SubirArchivoWorkspaceRequest;
use App\Http\Resources\Workspace\ArchivoWorkspaceResource;
use App\Http\Resources\Workspace\MemoriaAgenteResource;
use App\Services\Workspace\ArchivoWorkspaceService;
use App\Services\Workspace\MemoriaAgenteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WorkspaceController extends Controller
{
    public function __construct(
        private readonly ArchivoWorkspaceService $archivos,
        private readonly MemoriaAgenteService $memorias,
    ) {}

    public function listarArchivos(Request $request): JsonResponse
    {
        $agenteId = $request->query('agente_id') !== null ? (int) $request->query('agente_id') : null;
        $lista = $this->archivos->listar((int) $request->user()->id, $agenteId);

        return response()->json(['data' => ArchivoWorkspaceResource::collection($lista)]);
    }

    public function subirArchivo(SubirArchivoWorkspaceRequest $request): JsonResponse
    {
        $file = $request->file('archivo');
        $agenteId = $request->validated('agente_id');

        $archivo = $this->archivos->guardar(
            (int) $request->user()->id,
            (string) $file->getClientOriginalName(),
            (string) ($file->getClientMimeType() ?: 'application/octet-stream'),
            (string) $file->get(),
            $agenteId !== null ? (int) $agenteId : null,
        );

        return response()->json([
            'message' => 'Archivo guardado en el workspace privado',
            'data'    => new ArchivoWorkspaceResource($archivo),
        ], 201);
    }

    public function verTextoArchivo(Request $request, int $archivo): JsonResponse
    {
        $modelo = $this->archivos->verDelUsuario((int) $request->user()->id, $archivo);
        $texto = $this->archivos->leerContenidoTexto((int) $request->user()->id, $archivo);

        return response()->json([
            'data' => [
                'archivo' => new ArchivoWorkspaceResource($modelo),
                'texto'   => $texto,
            ],
        ]);
    }

    public function eliminarArchivo(Request $request, int $archivo): JsonResponse
    {
        $this->archivos->eliminar((int) $request->user()->id, $archivo);

        return response()->json(null, 204);
    }

    public function listarMemorias(Request $request): JsonResponse
    {
        $agenteId = $request->query('agente_id') !== null ? (int) $request->query('agente_id') : null;
        $busqueda = is_string($request->query('q')) ? $request->query('q') : null;
        $lista = $this->memorias->listar((int) $request->user()->id, $agenteId, $busqueda);

        return response()->json(['data' => MemoriaAgenteResource::collection($lista)]);
    }

    public function guardarMemoria(GuardarMemoriaAgenteRequest $request): JsonResponse
    {
        $datos = $request->validated();
        $memoria = $this->memorias->guardar(
            (int) $request->user()->id,
            (string) $datos['clave'],
            (string) $datos['contenido'],
            isset($datos['agente_id']) ? (int) $datos['agente_id'] : null,
            (string) ($datos['categoria'] ?? 'general'),
        );

        return response()->json([
            'message' => 'Memoria guardada correctamente',
            'data'    => new MemoriaAgenteResource($memoria),
        ], 201);
    }

    public function eliminarMemoria(Request $request, int $memoria): JsonResponse
    {
        $this->memorias->eliminar((int) $request->user()->id, $memoria);

        return response()->json(null, 204);
    }
}
