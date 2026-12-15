<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\StockAdjustmentController;
use Illuminate\Support\Facades\Route;

// Public Health & Authentication Routes
Route::get('/health', HealthController::class);
Route::post('/login', [AuthController::class, 'login']);

// Protected Routes (Sanctum)
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // Resource CRUD for Items
    Route::apiResource('items', ItemController::class);
    Route::get('items/{id}/adjustments', [StockAdjustmentController::class, 'index']);
    Route::post('items/{id}/adjustments', [StockAdjustmentController::class, 'store']);
});
