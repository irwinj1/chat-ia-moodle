<?php

use App\Http\Controllers\Api\Usuario\ConfigurarLiteLlmVirtualKeyController;
use App\Http\Controllers\Api\Usuario\UsuarioController;
use Illuminate\Support\Facades\Route;

// Credencial personal de LiteLLM del usuario autenticado (cifrada; nunca se devuelve).
Route::get('perfil/litellm-virtual-key', [ConfigurarLiteLlmVirtualKeyController::class, 'showOwn']);
Route::put('perfil/litellm-virtual-key', [ConfigurarLiteLlmVirtualKeyController::class, 'updateOwn'])
    ->middleware('throttle:15,1');

// Acceso granular por permiso: p. ej. un Coordinador de Carrera con `usuarios.ver`
// puede listar y ver usuarios, pero no editar, eliminar ni aprobar solicitudes.
Route::get('usuarios', [UsuarioController::class, 'index'])
    ->middleware('permiso:usuarios.ver,usuarios.crear,usuarios.editar,usuarios.eliminar,usuarios.aprobar,modelos.gestionar,grupos.gestionar');

Route::get('usuarios/{usuario}', [UsuarioController::class, 'show'])
    ->whereNumber('usuario')
    ->middleware('permiso:usuarios.ver,usuarios.editar,usuarios.aprobar');

Route::post('usuarios', [UsuarioController::class, 'store'])
    ->middleware('permiso:usuarios.crear');

// POST simulando PUT para soportar multipart/form-data desde el frontend.
Route::post('usuarios/{usuario}', [UsuarioController::class, 'update'])
    ->whereNumber('usuario')
    ->middleware('permiso:usuarios.editar');

Route::delete('usuarios/{usuario}', [UsuarioController::class, 'destroy'])
    ->whereNumber('usuario')
    ->middleware('permiso:usuarios.eliminar');

// Flujo de aprobación de solicitudes de registro.
Route::post('usuarios/{usuario}/aprobar', [UsuarioController::class, 'aprobar'])
    ->whereNumber('usuario')
    ->middleware('permiso:usuarios.aprobar');

Route::post('usuarios/{usuario}/rechazar', [UsuarioController::class, 'rechazar'])
    ->whereNumber('usuario')
    ->middleware('permiso:usuarios.aprobar');

// Clave de inferencia LiteLLM: se cifra y nunca se incluye en la respuesta.
Route::put('usuarios/{usuario}/litellm-virtual-key', [ConfigurarLiteLlmVirtualKeyController::class, 'update'])
    ->whereNumber('usuario')
    ->middleware('permiso:usuarios.virtual_key');
