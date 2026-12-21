<?php

use App\Http\Controllers\Api\Dashboard\DashboardController;
use Illuminate\Support\Facades\Route;

Route::get('dashboard/resumen', [DashboardController::class, 'resumen'])
    ->middleware('permiso:dashboard.ver');
