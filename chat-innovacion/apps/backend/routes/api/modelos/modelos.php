<?php

use App\Http\Controllers\Api\ModeloIa\ModeloIaController;
use Illuminate\Support\Facades\Route;

// Modelos que el usuario autenticado puede usar (alimenta el selector del chat)
Route::get('modelos', [ModeloIaController::class, 'index']);

// Catálogo disponible para gestionar modelos o asignar al aprobar solicitudes
Route::get('modelos/catalogo', [ModeloIaController::class, 'catalogo'])
    ->middleware('permiso:modelos.gestionar,usuarios.aprobar');

// Administración del catálogo y de las asignaciones
Route::middleware('permiso:modelos.gestionar')->group(function () {
    Route::post('modelos/sincronizar', [ModeloIaController::class, 'sincronizar']);
    Route::patch('modelos/{modelo}', [ModeloIaController::class, 'update'])->whereNumber('modelo');

    // Acepta códigos de rol con letras, números y guiones bajos (ej. DOCENTE, COORDINADOR_CARRERA)
    Route::get('roles/{rol}/modelos', [ModeloIaController::class, 'porRol'])->where('rol', '[A-Za-z0-9_]+');
    Route::put('roles/{rol}/modelos', [ModeloIaController::class, 'asignarARol'])->where('rol', '[A-Za-z0-9_]+');

    Route::get('usuarios/{usuario}/modelos', [ModeloIaController::class, 'asignados'])->whereNumber('usuario');
    Route::put('usuarios/{usuario}/modelos', [ModeloIaController::class, 'asignar'])->whereNumber('usuario');
});
