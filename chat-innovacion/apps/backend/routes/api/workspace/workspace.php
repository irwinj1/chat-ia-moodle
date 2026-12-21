<?php

use App\Http\Controllers\Api\Workspace\WorkspaceController;
use Illuminate\Support\Facades\Route;

Route::prefix('workspace')->group(function () {
    Route::get('archivos', [WorkspaceController::class, 'listarArchivos']);
    Route::post('archivos', [WorkspaceController::class, 'subirArchivo'])->middleware('throttle:20,1');
    Route::get('archivos/{archivo}/texto', [WorkspaceController::class, 'verTextoArchivo'])->whereNumber('archivo');
    Route::delete('archivos/{archivo}', [WorkspaceController::class, 'eliminarArchivo'])->whereNumber('archivo');

    Route::get('memorias', [WorkspaceController::class, 'listarMemorias']);
    Route::post('memorias', [WorkspaceController::class, 'guardarMemoria'])->middleware('throttle:30,1');
    Route::delete('memorias/{memoria}', [WorkspaceController::class, 'eliminarMemoria'])->whereNumber('memoria');
});
