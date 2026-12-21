<?php

use App\Http\Controllers\Api\Rol\RolController;
use Illuminate\Support\Facades\Route;

Route::get('roles', [RolController::class, 'index'])
    ->middleware('permiso:roles.gestionar,usuarios.ver,usuarios.crear,usuarios.editar,usuarios.aprobar,modelos.gestionar');

Route::get('permisos', [RolController::class, 'permisos'])
    ->middleware('permiso:roles.gestionar,usuarios.ver,usuarios.crear,usuarios.editar,usuarios.aprobar');

Route::middleware('permiso:roles.gestionar')->group(function () {
    Route::post('roles', [RolController::class, 'store']);
    Route::patch('roles/{rol}', [RolController::class, 'update'])->whereNumber('rol');
    Route::delete('roles/{rol}', [RolController::class, 'destroy'])->whereNumber('rol');
    Route::put('roles/{rol}/permisos', [RolController::class, 'sincronizarPermisos'])->whereNumber('rol');
});
