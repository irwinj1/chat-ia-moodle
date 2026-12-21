<?php

namespace App\Http\Controllers\Api\MotorAgente;

use App\Http\Controllers\Controller;
use App\Http\Requests\MotorAgente\EjecutarAgenteRequest;
use App\Http\Requests\MotorAgente\RechazarAprobacionRequest;
use App\Http\Resources\MotorAgente\AprobacionEjecucionResource;
use App\Http\Resources\MotorAgente\EjecucionAgenteResource;
use App\Services\MotorAgente\EjecutorAgenteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MotorAgenteController extends Controller
{
    public function __construct(private readonly EjecutorAgenteService $motor) {}

    public function herramientas(): JsonResponse
    {
        return response()->json(['data' => $this->motor->listarHerramientas()]);
    }

    public function index(Request $request): JsonResponse
    {
        $lista = $this->motor->listarEjecuciones((int) $request->user()->id);

        return response()->json(['data' => EjecucionAgenteResource::collection($lista)]);
    }

    public function store(EjecutarAgenteRequest $request): JsonResponse
    {
        $datos = $request->validated();
        $ejecucion = $this->motor->ejecutar(
            (int) $request->user()->id,
            (int) $datos['agente_id'],
            (int) $datos['modelo_id'],
            (string) $datos['mensaje'],
            isset($datos['conversacion_id']) ? (int) $datos['conversacion_id'] : null,
        );

        return response()->json([
            'message' => 'Ejecución de agente procesada',
            'data'    => new EjecucionAgenteResource($ejecucion),
        ], 201);
    }

    public function show(Request $request, int $ejecucion): JsonResponse
    {
        $modelo = $this->motor->verEjecucion((int) $request->user()->id, $ejecucion);

        return response()->json(['data' => new EjecucionAgenteResource($modelo)]);
    }

    public function cancelar(Request $request, int $ejecucion): JsonResponse
    {
        $modelo = $this->motor->cancelar((int) $request->user()->id, $ejecucion);

        return response()->json([
            'message' => 'Ejecución cancelada',
            'data'    => new EjecucionAgenteResource($modelo),
        ]);
    }

    public function aprobaciones(Request $request): JsonResponse
    {
        $estado = is_string($request->query('estado')) ? $request->query('estado') : null;
        $lista = $this->motor->listarAprobaciones((int) $request->user()->id, $estado);

        return response()->json(['data' => AprobacionEjecucionResource::collection($lista)]);
    }

    public function aprobar(Request $request, int $aprobacion): JsonResponse
    {
        $modelo = $this->motor->aprobarAccion((int) $request->user()->id, $aprobacion);

        return response()->json([
            'message' => 'Acción aprobada y ejecutada',
            'data'    => new AprobacionEjecucionResource($modelo),
        ]);
    }

    public function rechazar(RechazarAprobacionRequest $request, int $aprobacion): JsonResponse
    {
        $motivo = $request->validated('motivo');
        $modelo = $this->motor->rechazarAccion(
            (int) $request->user()->id,
            $aprobacion,
            is_string($motivo) ? $motivo : null,
        );

        return response()->json([
            'message' => 'Acción rechazada',
            'data'    => new AprobacionEjecucionResource($modelo),
        ]);
    }
}
