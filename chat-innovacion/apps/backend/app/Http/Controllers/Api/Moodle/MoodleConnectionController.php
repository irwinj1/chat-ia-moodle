<?php

namespace App\Http\Controllers\Api\Moodle;

use App\Http\Controllers\Controller;
use App\Integrations\Moodle\Dto\MoodleAssignmentDto;
use App\Integrations\Moodle\Dto\MoodleCategoryDto;
use App\Integrations\Moodle\Dto\MoodleCourseDto;
use App\Integrations\Moodle\Dto\MoodleSubmissionDto;
use App\Http\Requests\Moodle\IndexMoodleAssignmentsRequest;
use App\Http\Requests\Moodle\IndexMoodleSubmissionsRequest;
use App\Http\Requests\Moodle\IndexMoodleCategoriesRequest;
use App\Http\Requests\Moodle\IndexMoodleCoursesRequest;
use App\Http\Requests\Moodle\StoreMoodleConnectionRequest;
use App\Http\Resources\Moodle\MoodleSubmissionResource;
use App\Http\Resources\Moodle\MoodleAssignmentResource;
use App\Http\Resources\Moodle\MoodleCategoryResource;
use App\Http\Resources\Moodle\MoodleConnectionResource;
use App\Http\Resources\Moodle\MoodleCourseResource;
use App\Services\Moodle\MoodleConnectionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MoodleConnectionController extends Controller
{
    public function __construct(private readonly MoodleConnectionService $service) {}

    public function instancias(): JsonResponse
    {
        return response()->json(['data' => $this->service->instanciasDisponibles()]);
    }

    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'data' => MoodleConnectionResource::collection(
                $this->service->listar((int) $request->user()->id),
            ),
        ]);
    }

    public function store(StoreMoodleConnectionRequest $request): JsonResponse
    {
        $datos = $request->validated();
        $conexion = $this->service->conectar(
            usuarioId: (int) $request->user()->id,
            instanceKey: $datos['instance_key'],
            token: $datos['token'],
        );

        return response()->json([
            'message' => 'Conexión Moodle validada correctamente',
            'data' => new MoodleConnectionResource($conexion),
        ], 201);
    }

    public function categorias(IndexMoodleCategoriesRequest $request): JsonResponse
    {
        $categorias = $this->service->listarCategorias(
            (int) $request->user()->id,
            $request->validated('instance_key'),
        );
        $dto = array_map(static fn (array $categoria) => MoodleCategoryDto::desdeRespuesta($categoria), $categorias);

        return response()->json(['data' => MoodleCategoryResource::collection($dto)]);
    }

    public function cursos(IndexMoodleCoursesRequest $request): JsonResponse
    {
        $cursos = $this->service->listarCursosInscritos(
            (int) $request->user()->id,
            $request->validated('instance_key'),
        );
        $dto = array_map(static fn (array $curso) => MoodleCourseDto::desdeRespuesta($curso), $cursos);

        return response()->json(['data' => MoodleCourseResource::collection($dto)]);
    }

    public function contenidosCurso(IndexMoodleCoursesRequest $request, int $course): JsonResponse
    {
        $contenidos = $this->service->listarContenidosCurso(
            (int) $request->user()->id,
            $request->validated('instance_key'),
            $course,
        );

        return response()->json(['data' => $contenidos]);
    }

    public function asignaciones(IndexMoodleAssignmentsRequest $request): JsonResponse
    {
        $courseId = (int) $request->validated('course_id');
        $asignaciones = $this->service->listarAsignaciones(
            (int) $request->user()->id,
            $request->validated('instance_key'),
            $courseId,
        );
        $dto = array_map(static fn (array $asignacion) => MoodleAssignmentDto::desdeRespuesta($asignacion, $courseId), $asignaciones);

        return response()->json(['data' => MoodleAssignmentResource::collection($dto)]);
    }

    public function entregas(IndexMoodleSubmissionsRequest $request, int $assignment): JsonResponse
    {
        $entregas = $this->service->listarEntregas(
            (int) $request->user()->id,
            $request->validated('instance_key'),
            (int) $request->validated('course_id'),
            $assignment,
        );
        $dto = array_map(static fn (array $entrega) => MoodleSubmissionDto::desdeRespuesta($entrega), $entregas);

        return response()->json(['data' => MoodleSubmissionResource::collection($dto)]);
    }

    public function destroy(Request $request, string $instanceKey): JsonResponse
    {
        $this->service->revocar((int) $request->user()->id, $instanceKey);

        return response()->json(['message' => 'Conexión Moodle revocada correctamente']);
    }
}
