<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\AnalysisController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\RiskPatternController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\SpecialistController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/admin')->group(function () {
    // Public
    Route::post('/auth/login', [AuthController::class, 'login']);

    // Protected
    Route::middleware('admin.auth')->group(function () {
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::get('/auth/me', [AuthController::class, 'me']);

        Route::get('/dashboard/stats', [DashboardController::class, 'stats']);
        Route::get('/dashboard/trend', [DashboardController::class, 'trend']);

        Route::get('/users', [UserController::class, 'index']);
        Route::get('/users/{id}', [UserController::class, 'show']);
        Route::put('/users/{id}/block', [UserController::class, 'block']);

        Route::get('/analyses', [AnalysisController::class, 'index']);
        Route::get('/analyses/{id}', [AnalysisController::class, 'show']);

        Route::apiResource('/risk-patterns', RiskPatternController::class);
        Route::get('/risk-patterns-export', [RiskPatternController::class, 'export']);

        Route::get('/audit-logs', [AuditLogController::class, 'index']);

        Route::apiResource('/specialists', SpecialistController::class);
        Route::put('/specialists/{id}/verify', [SpecialistController::class, 'verify']);
        Route::get('/consultations', [SpecialistController::class, 'consultations']);
    });
});
