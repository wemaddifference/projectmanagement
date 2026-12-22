<?php

use App\Http\Controllers\Api;
use Illuminate\Support\Facades\Route;

// All routes are prefixed with /api/v1 (see bootstrap/app.php).
Route::post('auth/login', [Api\AuthController::class, 'login'])->middleware('throttle:10,1');

Route::middleware(['auth.api', 'throttle:240,1'])->group(function () {
    Route::post('auth/logout', [Api\AuthController::class, 'logout']);
    Route::get('me', [Api\AuthController::class, 'profile']);
    Route::get('dashboard', [Api\HomeController::class, 'dashboard']);
    Route::get('my-work', [Api\HomeController::class, 'myWork']);
    Route::get('notifications', [Api\HomeController::class, 'notifications']);
    Route::post('notifications/read-all', [Api\HomeController::class, 'readAll']);
    Route::post('comments', [Api\CommentController::class, 'store']);

    Route::get('timer', [Api\TimeController::class, 'current']);
    Route::post('timer/start', [Api\TimeController::class, 'start']);
    Route::post('timer/stop', [Api\TimeController::class, 'stop']);
    Route::post('timer/discard', [Api\TimeController::class, 'discard']);

    Route::get('projects', [Api\ProjectController::class, 'index']);
    Route::middleware('project.access')->scopeBindings()->prefix('projects/{project}')->group(function () {
        Route::get('/', [Api\ProjectController::class, 'show']);
        Route::get('tasks', [Api\TaskController::class, 'index']);
        Route::post('tasks', [Api\TaskController::class, 'store']);
        Route::get('tasks/{task}', [Api\TaskController::class, 'show']);
        Route::put('tasks/{task}', [Api\TaskController::class, 'update']);
        Route::delete('tasks/{task}', [Api\TaskController::class, 'destroy']);
        Route::post('tasks/{task}/toggle', [Api\TaskController::class, 'toggle']);
        Route::post('time-logs', [Api\TimeController::class, 'log']);
    });

    Route::prefix('crm')->middleware('staff')->group(function () {
        Route::get('summary', [Api\CrmController::class, 'summary']);
        Route::get('leads', [Api\CrmController::class, 'leads']);
        Route::post('leads', [Api\CrmController::class, 'storeLead']);
        Route::get('leads/{lead}', [Api\CrmController::class, 'showLead']);
        Route::get('deals', [Api\CrmController::class, 'deals']);
        Route::get('deals/{deal}', [Api\CrmController::class, 'showDeal']);
        Route::post('deals/{deal}/move', [Api\CrmController::class, 'moveDeal']);
        Route::post('activities', [Api\CrmController::class, 'storeActivity']);
        Route::post('activities/{activity}/toggle', [Api\CrmController::class, 'toggleActivity']);
    });
});
