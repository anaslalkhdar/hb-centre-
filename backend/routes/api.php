<?php

use App\Http\Controllers\Api\V1\ActivityLogController;
use App\Http\Controllers\Api\V1\AppointmentController;
use App\Http\Controllers\Api\V1\AthleteController;
use App\Http\Controllers\Api\V1\AthletePackageController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CareSessionController;
use App\Http\Controllers\Api\V1\CatalogController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\TwoFactorController;
use App\Http\Controllers\Api\V1\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:login');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);
        Route::post('two-factor/setup', [TwoFactorController::class, 'setup']);
        Route::post('two-factor/confirm', [TwoFactorController::class, 'confirm']);
        Route::delete('two-factor', [TwoFactorController::class, 'destroy']);

        Route::get('dashboard', DashboardController::class);
        Route::get('practitioners', [AppointmentController::class, 'practitioners']);

        Route::get('athletes', [AthleteController::class, 'index']);
        Route::post('athletes', [AthleteController::class, 'store']);
        Route::get('athletes/{athlete}', [AthleteController::class, 'show']);
        Route::put('athletes/{athlete}', [AthleteController::class, 'update']);
        Route::delete('athletes/{athlete}', [AthleteController::class, 'destroy']);
        Route::get('athletes/{athlete}/export', [AthleteController::class, 'export']);

        Route::get('appointments', [AppointmentController::class, 'index']);
        Route::post('appointments', [AppointmentController::class, 'store']);
        Route::put('appointments/{appointment}', [AppointmentController::class, 'update']);
        Route::delete('appointments/{appointment}', [AppointmentController::class, 'destroy']);

        Route::get('care-sessions', [CareSessionController::class, 'index']);
        Route::post('care-sessions', [CareSessionController::class, 'store']);
        Route::put('care-sessions/{careSession}', [CareSessionController::class, 'update']);
        Route::delete('care-sessions/{careSession}', [CareSessionController::class, 'destroy']);

        Route::get('athlete-packages', [AthletePackageController::class, 'index']);
        Route::post('athlete-packages', [AthletePackageController::class, 'store']);
        Route::post('athlete-packages/{athletePackage}/cancel', [AthletePackageController::class, 'cancel']);

        Route::get('payments', [PaymentController::class, 'index']);
        Route::post('payments', [PaymentController::class, 'store']);
        Route::delete('payments/{payment}', [PaymentController::class, 'destroy']);

        Route::get('resources', [CatalogController::class, 'resources']);
        Route::post('resources', [CatalogController::class, 'storeResource']);
        Route::put('resources/{resource}', [CatalogController::class, 'updateResource']);
        Route::delete('resources/{resource}', [CatalogController::class, 'destroyResource']);

        Route::get('business-hours', [CatalogController::class, 'hours']);
        Route::put('business-hours', [CatalogController::class, 'updateHours']);

        Route::get('techniques', [CatalogController::class, 'techniques']);
        Route::post('techniques', [CatalogController::class, 'storeTechnique']);
        Route::put('techniques/{technique}', [CatalogController::class, 'updateTechnique']);

        Route::get('services', [CatalogController::class, 'services']);
        Route::post('services', [CatalogController::class, 'storeService']);
        Route::put('services/{service}', [CatalogController::class, 'updateService']);

        Route::get('package-plans', [CatalogController::class, 'packagePlans']);
        Route::post('package-plans', [CatalogController::class, 'storePackagePlan']);
        Route::put('package-plans/{packagePlan}', [CatalogController::class, 'updatePackagePlan']);

        Route::get('users', [UserController::class, 'index']);
        Route::post('users', [UserController::class, 'store']);
        Route::put('users/{user}', [UserController::class, 'update']);
        Route::delete('users/{user}', [UserController::class, 'destroy']);

        Route::get('activity-logs', [ActivityLogController::class, 'index']);
    });
});
