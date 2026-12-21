<?php

namespace App\Http\Controllers\Api\Dashboard;

use App\Http\Controllers\Controller;
use App\Services\Dashboard\DashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardService $dashboardService,
    ) {}

    public function resumen(Request $request): JsonResponse
    {
        $datos = $this->dashboardService->resumen((int) $request->user()->id);

        return response()->json([
            'data' => $datos,
        ]);
    }
}
