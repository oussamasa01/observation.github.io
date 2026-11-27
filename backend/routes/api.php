<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClassRoomController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\ObservationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json(['status' => 'ok']));

Route::prefix('auth')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1');
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
    });
});

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index']);

    Route::get('/classes', [ClassRoomController::class, 'index']);
    Route::post('/classes', [ClassRoomController::class, 'store']);
    Route::get('/classes/{schoolClass}', [ClassRoomController::class, 'show']);
    Route::put('/classes/{schoolClass}', [ClassRoomController::class, 'update']);
    Route::delete('/classes/{schoolClass}', [ClassRoomController::class, 'destroy']);
    Route::get('/classes/{schoolClass}/students', [ClassRoomController::class, 'students']);

    Route::get('/students', [StudentController::class, 'index']);
    Route::post('/students', [StudentController::class, 'store']);
    Route::get('/students/{student}', [StudentController::class, 'show']);
    Route::put('/students/{student}', [StudentController::class, 'update']);
    Route::delete('/students/{student}', [StudentController::class, 'destroy']);
    Route::get('/students/{student}/observations', [StudentController::class, 'observations']);

    Route::get('/observations', [ObservationController::class, 'index']);
    Route::post('/observations', [ObservationController::class, 'store']);
    Route::get('/observations/{observation}', [ObservationController::class, 'show']);
    Route::put('/observations/{observation}', [ObservationController::class, 'update']);
    Route::delete('/observations/{observation}', [ObservationController::class, 'destroy']);

    Route::post('/imports/preview', [ImportController::class, 'preview']);
    Route::post('/imports/commit', [ImportController::class, 'commit']);

    Route::get('/reports/student/{student}', [ReportController::class, 'student']);
    Route::get('/reports/class/{schoolClass}', [ReportController::class, 'schoolClass']);
    Route::get('/reports/observations', [ReportController::class, 'observations']);

    Route::get('/settings', [SettingsController::class, 'index']);
    Route::post('/settings', [SettingsController::class, 'update']);

    Route::middleware('admin')->group(function () {
        Route::get('/users', [UserController::class, 'index']);
        Route::post('/users', [UserController::class, 'store']);
        Route::delete('/users/{user}', [UserController::class, 'destroy']);
    });
});
