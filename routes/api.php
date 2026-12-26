<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\LocationController;
use App\Support\ApiResponse;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    // Health check
    Route::get('/health', fn () => ApiResponse::success([
        'app' => config('app.name'),
        'status' => 'ok',
        'version' => 'v1',
        'timestamp' => now()->toIso8601String(),
    ], 'Ridematez API is running.'));

    // Authentication (Phone + OTP with signin=true / signin=false)
    Route::prefix('auth')->group(function (): void {
        Route::post('/otp/send', [AuthController::class, 'sendOtp']);
        Route::post('/otp/verify', [AuthController::class, 'verifyOtp']);

        Route::middleware('auth:sanctum')->group(function (): void {
            Route::post('/logout', [AuthController::class, 'logout']);
        });
    });

    // India Locations (offline-first sync by state)
    Route::prefix('locations')->group(function (): void {
        Route::get('/states', [LocationController::class, 'states']);
        Route::get('/', [LocationController::class, 'index']);
    });
});
