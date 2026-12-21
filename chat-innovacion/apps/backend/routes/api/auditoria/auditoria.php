<?php

use App\Http\Controllers\Api\Auditoria\AuditoriaController;
use Illuminate\Support\Facades\Route;

Route::get('auditoria', [AuditoriaController::class, 'index']);
Route::get('consumo/mio', [AuditoriaController::class, 'consumoMio']);
