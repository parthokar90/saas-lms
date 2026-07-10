<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\LiveClassController;

Route::prefix('v1')->group(function () {
    // Auth Routes
    Route::post('/login', [AuthController::class, 'login']);

    // Protected Routes
    Route::middleware('auth:sanctum')->group(function () {
        
        Route::post('/admin/live-classes', [LiveClassController::class, 'store']);

        Route::post('/logout', [AuthController::class, 'logout']);
    });
});
