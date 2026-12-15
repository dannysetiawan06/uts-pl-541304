<?php

use App\Http\Controllers\HealthController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'app' => 'UTS PL 541304 API',
        'status' => 'running',
    ]);
});

Route::get('/health', HealthController::class);
