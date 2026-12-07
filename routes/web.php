<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CarrierController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExceptionController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ShipmentController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VesselMapController;
use Illuminate\Support\Facades\Route;

// Public Landing & Quick Tracking
Route::get('/', [LandingController::class, 'index'])->name('landing');
Route::get('/track', [LandingController::class, 'track'])->name('public.track');

// Authentication
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->name('register.store');
Route::get('/login/quick/{role}', [AuthController::class, 'quickLogin'])->name('login.quick');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Authenticated Platform Routes
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Role Dashboards
    Route::get('/admin/dashboard', [DashboardController::class, 'admin'])
        ->middleware('role:admin')
        ->name('admin.dashboard');
    Route::post('/admin/settings/delay-rules', [DashboardController::class, 'updateDelaySettings'])
        ->middleware('role:admin')
        ->name('admin.settings.delay');

    Route::get('/operator/dashboard', [DashboardController::class, 'operator'])
        ->middleware('role:admin,operator')
        ->name('operator.dashboard');

    Route::get('/customer/dashboard', [DashboardController::class, 'customer'])
        ->middleware('role:admin,operator,customer')
        ->name('customer.dashboard');

    // Shipments & Tracking & Map
    Route::resource('shipments', ShipmentController::class);
    Route::post('/shipments/{shipment}/tracking', [ShipmentController::class, 'addTracking'])
        ->middleware('role:admin,operator')
        ->name('shipments.tracking.store');

    Route::get('/tracking', [ShipmentController::class, 'trackingPage'])->name('tracking.index');
    Route::get('/map', [VesselMapController::class, 'index'])->name('map.index');
    Route::get('/map/ports', [VesselMapController::class, 'portsData'])->name('map.ports.data');
    Route::get('/map/vessels', [VesselMapController::class, 'vesselsData'])->name('map.vessels.data');
    Route::get('/map/simulation/{shipment}', [VesselMapController::class, 'simulationData'])->name('map.simulation.data');
    Route::get('/map/vessels/{vessel}', [VesselMapController::class, 'show'])->name('map.vessels.show');
    Route::post('/map/vessels/sync', [VesselMapController::class, 'sync'])
        ->middleware('role:admin,operator')
        ->name('map.vessels.sync');

    // Exceptions
    Route::get('/exceptions', [ExceptionController::class, 'index'])->name('exceptions.index');
    Route::post('/exceptions', [ExceptionController::class, 'store'])
        ->middleware('role:admin,operator')
        ->name('exceptions.store');
    Route::patch('/exceptions/{exception}', [ExceptionController::class, 'update'])
        ->middleware('role:admin,operator')
        ->name('exceptions.update');

    // Carriers & Locations (Viewable by Admin & Operator; Mutated by Admin only)
    Route::get('/carriers', [CarrierController::class, 'index'])
        ->middleware('role:admin,operator')
        ->name('carriers.index');
    Route::resource('carriers', CarrierController::class)
        ->except(['index', 'show'])
        ->middleware('role:admin');
    Route::get('/carriers/{carrier}', [CarrierController::class, 'show'])
        ->middleware('role:admin,operator')
        ->name('carriers.show');

    Route::get('/locations', [LocationController::class, 'index'])
        ->middleware('role:admin,operator')
        ->name('locations.index');
    Route::get('/locations/geocode', [LocationController::class, 'geocode'])
        ->middleware('role:admin,operator')
        ->name('locations.geocode');
    Route::resource('locations', LocationController::class)
        ->except(['index', 'show'])
        ->middleware('role:admin');

    // Admin Users & Audit Logs
    Route::resource('users', UserController::class)
        ->except(['show'])
        ->middleware('role:admin');
    Route::get('/audit-logs', [AuditLogController::class, 'index'])
        ->middleware('role:admin')
        ->name('audit-logs.index');

    // In-App Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
});
