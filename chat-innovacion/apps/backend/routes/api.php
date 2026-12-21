<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rutas API — archivo maestro
|--------------------------------------------------------------------------
|
| Cada módulo tiene su carpeta routes/api/<modulo>/ (aunque contenga un solo
| archivo). Todas las carpetas se cargan automáticamente.
|
| Protegido por defecto: toda ruta exige JWT (auth:api). Una ruta pública se
| declara de forma explícita en su archivo con ->withoutMiddleware('auth:api').
|
*/

Route::middleware('auth:api')->group(function () {
    foreach (glob(base_path('routes/api/*/*.php')) as $archivo) {
        require $archivo;
    }
});
