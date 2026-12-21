<?php

use App\Http\Controllers\Api\MotorAgente\MotorAgenteController;
use Illuminate\Support\Facades\Route;

Route::get('herramientas', [MotorAgenteController::class, 'herramientas']);

Route::prefix('ejecuciones-agente')->group(function () {
    Route::get('/', [MotorAgenteController::class, 'index']);
    Route::post('/', [MotorAgenteController::class, 'store'])->middleware('throttle:20,1');
    Route::get('{ejecucion}', [MotorAgenteController::class, 'show'])->whereNumber('ejecucion');
    Route::post('{ejecucion}/cancelar', [MotorAgenteController::class, 'cancelar'])->whereNumber('ejecucion');
});

Route::prefix('aprobaciones')->group(function () {
    Route::get('/', [MotorAgenteController::class, 'aprobaciones']);
    Route::post('{aprobacion}/aprobar', [MotorAgenteController::class, 'aprobar'])
        ->whereNumber('aprobacion')
        ->middleware('throttle:10,1');
    Route::post('{aprobacion}/rechazar', [MotorAgenteController::class, 'rechazar'])
        ->whereNumber('aprobacion')
        ->middleware('throttle:20,1');
});
