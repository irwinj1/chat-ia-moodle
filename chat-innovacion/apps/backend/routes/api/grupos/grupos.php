<?php

use App\Http\Controllers\Api\Grupo\GrupoController;
use Illuminate\Support\Facades\Route;

Route::get('grupos', [GrupoController::class, 'index'])
    ->middleware('permiso:grupos.gestionar,usuarios.aprobar');

Route::middleware('permiso:grupos.gestionar')->group(function () {
    Route::post('grupos', [GrupoController::class, 'store']);
    Route::patch('grupos/{grupo}', [GrupoController::class, 'update'])->whereNumber('grupo');
    Route::delete('grupos/{grupo}', [GrupoController::class, 'destroy'])->whereNumber('grupo');
    Route::put('grupos/{grupo}/agentes', [GrupoController::class, 'sincronizarAgentes'])->whereNumber('grupo');
    Route::put('grupos/{grupo}/usuarios', [GrupoController::class, 'sincronizarUsuarios'])->whereNumber('grupo');

    Route::get('usuarios/{usuario}/grupos', [GrupoController::class, 'gruposDeUsuario'])->whereNumber('usuario');
    Route::put('usuarios/{usuario}/grupos', [GrupoController::class, 'sincronizarGruposDeUsuario'])->whereNumber('usuario');
});
