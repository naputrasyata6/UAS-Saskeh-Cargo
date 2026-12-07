<?php

use App\Http\Controllers\Api\ApiAuthController;
use App\Http\Controllers\Api\ApiResourceController;
use App\Http\Controllers\Api\ApiShipmentController;
use App\Http\Controllers\Api\ApiVesselController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| SASKEH CARGO REST API v1
|--------------------------------------------------------------------------
*/

// Public Auth & External Telemetry
Route::post('/register', [ApiAuthController::class, 'register']);
Route::post('/login', [ApiAuthController::class, 'login']);
Route::get('/weather', [ApiResourceController::class, 'weather']);
Route::get('/geocode', [ApiResourceController::class, 'geocode']);

// Authenticated API Endpoints (Bearer Token via PersonalAccessToken)
Route::middleware('auth.api')->group(function () {
    Route::post('/logout', [ApiAuthController::class, 'logout']);
    Route::get('/user', [ApiAuthController::class, 'user']);

    // Dashboard Analytics
    Route::get('/dashboard', [ApiResourceController::class, 'dashboard']);

    // Shipments & Tracking
    Route::get('/shipments', [ApiShipmentController::class, 'index']);
    Route::post('/shipments', [ApiShipmentController::class, 'store']);
    Route::get('/shipments/{id}', [ApiShipmentController::class, 'show']);
    Route::put('/shipments/{id}', [ApiShipmentController::class, 'update']);
    Route::patch('/shipments/{id}', [ApiShipmentController::class, 'update']);
    Route::delete('/shipments/{id}', [ApiShipmentController::class, 'destroy']);
    Route::get('/shipments/{id}/tracking', [ApiShipmentController::class, 'tracking']);
    Route::post('/shipments/{id}/tracking', [ApiShipmentController::class, 'addTracking']);

    // Carriers
    Route::get('/carriers', [ApiResourceController::class, 'carriers']);
    Route::post('/carriers', [ApiResourceController::class, 'storeCarrier']);

    // Locations
    Route::get('/locations', [ApiResourceController::class, 'locations']);
    Route::post('/locations', [ApiResourceController::class, 'storeLocation']);

    // Exceptions
    Route::get('/shipments/{id}/exceptions', [ApiResourceController::class, 'shipmentExceptions']);
    Route::post('/shipments/{id}/exceptions', [ApiResourceController::class, 'storeException']);
    Route::patch('/exceptions/{id}', [ApiResourceController::class, 'updateException']);

    // Notifications
    Route::get('/notifications', [ApiResourceController::class, 'notifications']);
    Route::patch('/notifications/{id}/read', [ApiResourceController::class, 'markNotificationRead']);

    // Real-World AIS Vessels
    Route::get('/vessels', [ApiVesselController::class, 'index']);
    Route::get('/vessels/{id}', [ApiVesselController::class, 'show']);
    Route::post('/vessels/sync', [ApiVesselController::class, 'sync']);
});
