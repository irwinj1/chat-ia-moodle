<?php

use App\Http\Controllers\Api\Chat\ChatController;
use Illuminate\Support\Facades\Route;

Route::prefix('conversaciones')->group(function () {
    Route::get('/', [ChatController::class, 'index']);
    Route::post('/', [ChatController::class, 'store']);

    Route::get('{conversacion}', [ChatController::class, 'show'])->whereNumber('conversacion');
    Route::patch('{conversacion}', [ChatController::class, 'update'])->whereNumber('conversacion');
    Route::delete('{conversacion}', [ChatController::class, 'destroy'])->whereNumber('conversacion');

    Route::get('{conversacion}/mensajes', [ChatController::class, 'mensajes'])->whereNumber('conversacion');

    // Devuelve text/event-stream. El throttle acota el costo: una API key
    // institucional compartida sin límite es riesgo de gasto directo (RNF-05)
    Route::post('{conversacion}/mensajes', [ChatController::class, 'enviarMensaje'])
        ->whereNumber('conversacion')
        ->middleware('throttle:20,1');
});
