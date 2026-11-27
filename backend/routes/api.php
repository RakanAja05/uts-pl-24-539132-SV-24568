<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PlantController;
use App\Http\Controllers\Api\WateringLogController;
use App\Http\Controllers\HealthCheckController;
use Illuminate\Support\Facades\Route;

Route::get('/health', [HealthCheckController::class, 'check']);

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::apiResource('plants', PlantController::class);
    Route::get('plants/{plant}/waterings', [WateringLogController::class, 'index']);
    Route::post('plants/{plant}/waterings', [WateringLogController::class, 'store']);
});
