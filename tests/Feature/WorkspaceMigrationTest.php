<?php

use App\Models\Task;
use App\Models\TaskList;
use App\Models\TaskListGroup;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

uses(DatabaseMigrations::class);

test('workspace migration backfills Personal workspace without losing nested lists, groups, or tasks on SQLite', function () {
    Artisan::call('migrate:rollback', ['--path' => 'database/migrations/2026_12_13_110000_create_mcp_oauth_grants_table.php']);
    Artisan::call('migrate:rollback', ['--path' => 'database/migrations/2026_12_12_161000_create_workspaces_table.php']);

    $now = now();
    $userId = DB::table('users')->insertGetId([
        'name' => 'Legacy User',
        'email' => 'legacy@example.com',
        'password' => bcrypt('password'),
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $parentListId = DB::table('task_lists')->insertGetId([
        'title' => 'Parent List',
        'user_id' => $userId,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $childListId = DB::table('task_lists')->insertGetId([
        'title' => 'Child List',
        'user_id' => $userId,
        'parent_task_list_id' => $parentListId,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $groupId = DB::table('task_list_groups')->insertGetId([
        'title' => 'Legacy Group',
        'user_id' => $userId,
        'task_list_id' => $parentListId,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $taskId = DB::table('tasks')->insertGetId([
        'title' => 'Legacy Task',
        'state' => 'open',
        'user_id' => $userId,
        'parent_list_type' => TaskListGroup::class,
        'parent_list_id' => $groupId,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    Artisan::call('migrate');

    $workspace = Workspace::where('user_id', $userId)->firstOrFail();
    $childList = TaskList::findOrFail($childListId);
    $group = TaskListGroup::findOrFail($groupId);
    $task = Task::findOrFail($taskId);

    expect($workspace->title)->toBe('Personal')
        ->and(TaskList::findOrFail($parentListId)->workspace_id)->toBe($workspace->id)
        ->and($childList->workspace_id)->toBe($workspace->id)
        ->and($childList->parent_task_list_id)->toBe($parentListId)
        ->and($group->workspace_id)->toBe($workspace->id)
        ->and($group->task_list_id)->toBe($parentListId)
        ->and($task->workspace_id)->toBe($workspace->id);
});
