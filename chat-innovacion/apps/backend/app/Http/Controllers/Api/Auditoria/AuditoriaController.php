<?php

namespace App\Http\Controllers\Api\Auditoria;

use App\Http\Controllers\Controller;
use App\Http\Resources\Auditoria\EventoAuditoriaResource;
use App\Services\Auditoria\AuditoriaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuditoriaController extends Controller
{
    public function __construct(private readonly AuditoriaService $auditoria) {}

    public function index(Request $request): JsonResponse
    {
        $page = max(1, (int) $request->query('page', '1'));
        $perPage = min(50, max(1, (int) $request->query('per_page', '20')));
        $accion = is_string($request->query('accion')) ? $request->query('accion') : null;
        $soloPropios = $request->query('alcance', 'propio') !== 'global';

        $resultado = $this->auditoria->paginarEventos(
            (int) $request->user()->id,
            $page,
            $perPage,
            $accion,
            $soloPropios,
        );

        return response()->json([
            'data'       => EventoAuditoriaResource::collection($resultado['data']),
            'pagination' => [
                'total'        => $resultado['total'],
                'page'         => $page,
                'per_page'     => $perPage,
                'total_pages'  => (int) ceil($resultado['total'] / $perPage),
            ],
        ]);
    }

    public function consumoMio(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $this->auditoria->resumenConsumoUsuario((int) $request->user()->id),
        ]);
    }
}
