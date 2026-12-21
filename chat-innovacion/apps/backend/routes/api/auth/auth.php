<?php

use App\Http\Controllers\Api\Auth\AuthController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    // Públicas: login y refresh (el refresh se usa cuando el token ya venció;
    // tymon valida la firma y que esté dentro de refresh_ttl)
    Route::post('login',    [AuthController::class, 'login'])->withoutMiddleware('auth:api');
    Route::post('registro', [AuthController::class, 'registro'])->withoutMiddleware('auth:api');

    // Acceso por código. El throttle es imprescindible: solicitar() manda un
    // correo de verdad, así que sin límite es un amplificador de spam.
    Route::post('codigo/solicitar', [AuthController::class, 'solicitarCodigo'])
        ->withoutMiddleware('auth:api')
        ->middleware('throttle:6,1');

    Route::post('codigo/verificar', [AuthController::class, 'verificarCodigo'])
        ->withoutMiddleware('auth:api')
        ->middleware('throttle:10,1');
    Route::post('refresh', [AuthController::class, 'refresh'])->withoutMiddleware('auth:api');

    // Protegidas
    Route::post('logout',  [AuthController::class, 'logout']);
});
