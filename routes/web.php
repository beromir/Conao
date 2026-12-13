<?php

use App\Http\Controllers\ArchiveController;
use App\Http\Controllers\ClosedTasksController;
use App\Http\Controllers\InboxController;
use App\Http\Controllers\McpOAuthApprovalController;
use App\Http\Controllers\McpSettingsController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TaskListController;
use App\Http\Controllers\TaskListGroupController;
use App\Http\Controllers\TodayController;
use App\Http\Controllers\UpcomingController;
use App\Http\Controllers\WorkspaceController;
use App\Http\Middleware\EnsureMcpEnabled;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/', function () {
        return to_route('inbox');
    })->name('home');

    Route::get('/inbox', [InboxController::class, 'index'])->name('inbox');
    Route::get('/today', [TodayController::class, 'index'])->name('today');
    Route::get('/upcoming', [UpcomingController::class, 'index'])->name('upcoming');
    Route::get('/closed-tasks', [ClosedTasksController::class, 'index'])->name('closedTasks');
    Route::get('/archive', [ArchiveController::class, 'index'])->name('archive');

    Route::post('/workspaces', [WorkspaceController::class, 'store'])->name('workspaces.store');
    Route::patch('/workspaces/{workspace}', [WorkspaceController::class, 'update'])->name('workspaces.update');
    Route::delete('/workspaces/{workspace}', [WorkspaceController::class, 'destroy'])->name('workspaces.destroy');
    Route::post('/workspaces/{workspace}/switch', [WorkspaceController::class, 'switch'])->name('workspaces.switch');

    Route::patch('/tasks/change-state', [TaskController::class, 'changeState'])->name('tasks.changeState');
    Route::patch('/tasks/move', [TaskController::class, 'move'])->name('tasks.move');
    Route::post('/archive', [ArchiveController::class, 'archive']);
    Route::post('/unarchive', [ArchiveController::class, 'unarchive']);

    Route::resource('tasks', TaskController::class);
    Route::resource('taskLists', TaskListController::class);
    Route::resource('taskListGroups', TaskListGroupController::class);

    Route::post('/task-lists/merge', [TaskListController::class, 'mergeTaskLists'])->name('taskLists.merge');

    Route::middleware(EnsureMcpEnabled::class)->group(function () {
        Route::post('/oauth/mcp-approve', McpOAuthApprovalController::class)->name('mcp.oauth.approve');
        Route::get('/settings/mcp', [McpSettingsController::class, 'index'])->name('settings.mcp');
        Route::delete('/settings/mcp/connections/{clientId}', [McpSettingsController::class, 'destroy'])->name('settings.mcp.destroy');
    });
});

require __DIR__.'/auth.php';
