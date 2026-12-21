<?php

use App\Http\Controllers\Api\Agente\AgenteController;
use Illuminate\Support\Facades\Route;

Route::get('agentes', [AgenteController::class, 'index']);

Route::middleware('permiso:agentes.gestionar')->group(function () {
    Route::get('agentes/catalogo', [AgenteController::class, 'catalogo']);
    Route::post('agentes', [AgenteController::class, 'store']);
    Route::post('agentes/importar', [AgenteController::class, 'importar']);
    Route::patch('agentes/{agente}/estado', [AgenteController::class, 'cambiarEstado'])->whereNumber('agente');
    Route::get('agentes/{agente}/versiones', [AgenteController::class, 'versiones'])->whereNumber('agente');
    Route::post('agentes/{agente}/versiones', [AgenteController::class, 'publicarVersion'])->whereNumber('agente');
});
