<?php

use App\Http\Controllers\AttentionFeedController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BacklogController;
use App\Http\Controllers\BoardController;
use App\Http\Controllers\BugReportController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\SprintController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/', DashboardController::class)->name('dashboard');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

    Route::resource('projects', ProjectController::class)->except(['destroy']);
    Route::post('/projects/{project}/activate', [ProjectController::class, 'activate'])->name('projects.activate');

    Route::prefix('/projects/{project}')
        ->name('projects.')
        ->scopeBindings()
        ->group(function (): void {
            // Backlog
            Route::get('/backlog', [BacklogController::class, 'index'])->name('backlog.index');
            Route::post('/backlog', [BacklogController::class, 'store'])->name('backlog.store');
            Route::patch('/backlog/reorder', [BacklogController::class, 'reorder'])->name('backlog.reorder');
            Route::get('/items/{workItem}/edit', [BacklogController::class, 'edit'])->name('items.edit');
            Route::put('/items/{workItem}', [BacklogController::class, 'update'])->name('items.update');
            Route::delete('/items/{workItem}', [BacklogController::class, 'destroy'])->name('items.destroy');

            // Board
            Route::get('/board', [BoardController::class, 'index'])->name('board.index');
            Route::patch('/board/wip-limits', [BoardController::class, 'updateWipLimits'])->name('board.wip-limits');
            Route::patch('/items/{workItem}/move', [BoardController::class, 'move'])->name('items.move');
            Route::post('/items/{workItem}/block', [BoardController::class, 'block'])->name('items.block');
            Route::post('/items/{workItem}/unblock', [BoardController::class, 'unblock'])->name('items.unblock');

            // Sprints
            Route::get('/sprints', [SprintController::class, 'index'])->name('sprints.index');
            Route::post('/sprints', [SprintController::class, 'store'])->name('sprints.store');
            Route::get('/sprints/{sprint}', [SprintController::class, 'show'])->name('sprints.show');
            Route::put('/sprints/{sprint}', [SprintController::class, 'update'])->name('sprints.update');
            Route::delete('/sprints/{sprint}', [SprintController::class, 'destroy'])->name('sprints.destroy');
            Route::post('/sprints/{sprint}/items', [SprintController::class, 'addItem'])->name('sprints.items.add');
            Route::delete('/sprints/{sprint}/items/{workItem}', [SprintController::class, 'removeItem'])->name('sprints.items.remove');
            Route::post('/sprints/{sprint}/start', [SprintController::class, 'start'])->name('sprints.start');
            Route::post('/sprints/{sprint}/complete', [SprintController::class, 'complete'])->name('sprints.complete');

            // Bugs
            Route::get('/bugs', [BugReportController::class, 'index'])->name('bugs.index');
            Route::get('/bugs/create', [BugReportController::class, 'create'])->name('bugs.create');
            Route::post('/bugs', [BugReportController::class, 'store'])->name('bugs.store');

            // Attention Feed (Extension)
            Route::get('/attention', AttentionFeedController::class)->name('attention.index');
        });
});
