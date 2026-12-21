<?php

use App\Http\Controllers\Api\Configuracion\AparienciaController;
use Illuminate\Support\Facades\Route;

// Lectura pública de identidad visual (nombre de plataforma, institución, textos e imágenes del login).
Route::get('sistema/apariencia', [AparienciaController::class, 'show'])
    ->withoutMiddleware('auth:api');

Route::get('sistema/apariencia/imagen/{tipo}', [AparienciaController::class, 'imagen'])
    ->whereIn('tipo', ['logo', 'login'])
    ->withoutMiddleware('auth:api');

// Edición protegida (POST multipart/form-data para admitir subida de imágenes).
Route::post('sistema/apariencia', [AparienciaController::class, 'update'])
    ->middleware('permiso:apariencia.gestionar');
