<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;

use App\Http\Controllers\HabitController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\CalendarController;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    // Dashboard Metrics
    Route::get('/dashboard/metrics', [DashboardController::class, 'metrics']);

    // Habits CRUD
    Route::apiResource('habits', HabitController::class);
    // Habit Checklist Toggle
    Route::post('/habits/{habit}/toggle', [HabitController::class, 'toggle']);

    // Tasks CRUD
    Route::apiResource('tasks', TaskController::class);
    // Task Status Toggle
    Route::post('/tasks/{task}/toggle', [TaskController::class, 'toggle']);

    // Calendar
    Route::get('/calendar/events', [CalendarController::class, 'events']);
});
