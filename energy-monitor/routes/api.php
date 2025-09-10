<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ReadingController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// Basic gateway data endpoint (protected by auth)
Route::middleware(['auth:sanctum'])->prefix('dashboard')->group(function () {
    Route::get('/gateways', function () {
        return response()->json(\App\Models\Gateway::all());
    });
});

// Basic gateway data endpoints (protected by auth)
Route::middleware(['auth:sanctum'])->prefix('gateway')->group(function () {
    Route::get('/{gateway}/readings', function ($gateway) {
        return response()->json(
            \App\Models\Reading::whereHas('register.device', function ($query) use ($gateway) {
                $query->where('gateway_id', $gateway);
            })->latest()->take(100)->get()
        );
    });
});



// Reading endpoint for Python poller (temporarily without auth for testing)
Route::post('/readings', [ReadingController::class, 'store']);

// Parameter reading endpoint for Python poller (individual parameter values)
Route::post('/parameter-readings', [ReadingController::class, 'storeParameterReading']);

// Device status endpoint for Python poller
Route::post('/device-status', [ReadingController::class, 'updateDeviceStatus']);

// Device configuration endpoint for Python poller
Route::get('/poller-config', [\App\Http\Controllers\Api\DeviceController::class, 'getPollerConfig']);

// Health check endpoints (no auth required)
Route::get('/health', [\App\Http\Controllers\HealthController::class, 'check']);
Route::get('/health/detailed', [\App\Http\Controllers\HealthController::class, 'detailed']);

// Test endpoint
Route::post('/test', function () {
    return response()->json(['message' => 'Test endpoint working']);
});

// Test controller endpoint
Route::post('/test-controller', [ReadingController::class, 'index']);

// Test parameter reading method
Route::post('/test-param', [ReadingController::class, 'storeParameterReading']);
