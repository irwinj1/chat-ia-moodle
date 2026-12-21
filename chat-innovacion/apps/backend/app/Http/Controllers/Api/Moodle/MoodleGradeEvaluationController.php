<?php

namespace App\Http\Controllers\Api\Moodle;

use App\Http\Controllers\Controller;
use App\Http\Requests\Moodle\StoreMoodleGradeEvaluationRequest;
use App\Http\Requests\Moodle\UpdateMoodleGradeEvaluationRequest;
use App\Http\Resources\Moodle\MoodleGradeEvaluationResource;
use App\Services\Moodle\MoodleGradeEvaluationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MoodleGradeEvaluationController extends Controller
{
    public function __construct(private readonly MoodleGradeEvaluationService $service) {}

    public function index(Request $request): JsonResponse
    {
        $status = is_string($request->query('status')) ? $request->query('status') : null;

        return response()->json([
            'data' => MoodleGradeEvaluationResource::collection(
                $this->service->listar((int) $request->user()->id, $status),
            ),
        ]);
    }

    public function show(Request $request, int $evaluation): JsonResponse
    {
        return response()->json([
            'data' => new MoodleGradeEvaluationResource(
                $this->service->ver((int) $request->user()->id, $evaluation),
            ),
        ]);
    }

    public function store(StoreMoodleGradeEvaluationRequest $request): JsonResponse
    {
        $evaluation = $this->service->generarPropuesta((int) $request->user()->id, $request->validated());

        return response()->json(
            ['data' => new MoodleGradeEvaluationResource($evaluation)],
            $evaluation->wasRecentlyCreated ? 201 : 200,
        );
    }

    public function update(UpdateMoodleGradeEvaluationRequest $request, int $evaluation): JsonResponse
    {
        return response()->json([
            'data' => new MoodleGradeEvaluationResource(
                $this->service->actualizar((int) $request->user()->id, $evaluation, $request->validated()),
            ),
        ]);
    }

    public function approve(Request $request, int $evaluation): JsonResponse
    {
        return response()->json([
            'data' => new MoodleGradeEvaluationResource(
                $this->service->aprobar((int) $request->user()->id, $evaluation),
            ),
        ]);
    }

    public function reject(Request $request, int $evaluation): JsonResponse
    {
        return response()->json([
            'data' => new MoodleGradeEvaluationResource(
                $this->service->rechazar((int) $request->user()->id, $evaluation),
            ),
        ]);
    }
}
