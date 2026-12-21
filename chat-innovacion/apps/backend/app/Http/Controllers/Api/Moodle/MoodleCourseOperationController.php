<?php

namespace App\Http\Controllers\Api\Moodle;

use App\Http\Controllers\Controller;
use App\Http\Requests\Moodle\StoreMoodleCourseOperationRequest;
use App\Http\Resources\Moodle\MoodleOperationResource;
use App\Services\Moodle\MoodleCourseOperationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MoodleCourseOperationController extends Controller
{
    public function __construct(private readonly MoodleCourseOperationService $service) {}

    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'data' => MoodleOperationResource::collection(
                $this->service->listar((int) $request->user()->id),
            ),
        ]);
    }

    public function store(StoreMoodleCourseOperationRequest $request): JsonResponse
    {
        $operacion = $this->service->prepararCreacion(
            (int) $request->user()->id,
            $request->validated(),
        );

        return response()->json([
            'message' => 'Plan de creación preparado; confirma para ejecutarlo en Moodle',
            'data' => new MoodleOperationResource($operacion),
        ], 201);
    }

    public function approve(Request $request, int $operation): JsonResponse
    {
        $operacion = $this->service->aprobarCreacion((int) $request->user()->id, $operation);

        return response()->json([
            'message' => 'Operación Moodle procesada',
            'data' => new MoodleOperationResource($operacion),
        ]);
    }

    public function reject(Request $request, int $operation): JsonResponse
    {
        $operacion = $this->service->rechazar((int) $request->user()->id, $operation);

        return response()->json([
            'message' => 'Operación Moodle rechazada',
            'data' => new MoodleOperationResource($operacion),
        ]);
    }
}
