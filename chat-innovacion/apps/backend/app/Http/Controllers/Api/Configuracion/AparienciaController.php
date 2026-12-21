<?php

namespace App\Http\Controllers\Api\Configuracion;

use App\Http\Controllers\Controller;
use App\Http\Requests\Configuracion\UpdateAparienciaRequest;
use App\Http\Resources\Configuracion\AparienciaResource;
use App\Services\Configuracion\ConfiguracionSistemaService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AparienciaController extends Controller
{
    public function __construct(
        private readonly ConfiguracionSistemaService $configuracion,
    ) {}

    public function show(): JsonResponse
    {
        return response()->json([
            'data' => new AparienciaResource($this->configuracion->obtener()),
        ]);
    }

    public function update(UpdateAparienciaRequest $request): JsonResponse
    {
        $actualizada = $this->configuracion->actualizar(
            $request->validated(),
            $request->file('logo_principal'),
            $request->file('login_imagen'),
            (int) $request->user()->id,
        );

        return response()->json([
            'message' => 'Identidad visual y textos actualizados correctamente.',
            'data'    => new AparienciaResource($actualizada),
        ]);
    }

    public function imagen(string $tipo): BinaryFileResponse
    {
        $archivo = $this->configuracion->resolverImagen($tipo);

        return response()->file($archivo['path'], [
            'Content-Type'           => $archivo['mime'],
            'Cache-Control'          => 'public, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
