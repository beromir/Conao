<?php

use App\Mcp\Servers\ConaoServer;
use App\Mcp\Tools\ChangeTaskStateTool;
use App\Mcp\Tools\CreateTaskTool;
use App\Mcp\Tools\GetTaskTool;
use App\Mcp\Tools\GetWorkspaceTool;
use App\Mcp\Tools\ListTaskListsTool;
use App\Mcp\Tools\ListTasksTool;
use App\Mcp\Tools\MoveTaskTool;
use App\Mcp\Tools\ToggleChecklistItemTool;
use App\Mcp\Tools\UpdateTaskTool;
use App\Models\Task;
use App\Models\User;
use App\Models\Workspace;
use App\Support\McpScope;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

function bindMcpScope(Workspace $workspace, bool $canWrite): void
{
    app(McpScope::class)->set($workspace, $canWrite);
}

test('read-only MCP scope exposes only read tools and blocks write tool execution', function () {
    $user = User::factory()->create();
    $workspace = Workspace::factory()->for($user)->create(['title' => 'Personal']);

    bindMcpScope($workspace, canWrite: false);

    ConaoServer::actingAs($user)
        ->tools()
        ->assertRegistered([
            GetWorkspaceTool::class,
            ListTaskListsTool::class,
            ListTasksTool::class,
            GetTaskTool::class,
        ])
        ->assertNotRegistered([
            CreateTaskTool::class,
            UpdateTaskTool::class,
            ChangeTaskStateTool::class,
            MoveTaskTool::class,
            ToggleChecklistItemTool::class,
        ]);

    ConaoServer::actingAs($user)
        ->tool(CreateTaskTool::class, ['title' => 'Blocked task'])
        ->assertHasErrors();

    expect(Task::count())->toBe(0);
});

test('read-write MCP scope exposes all nine tools', function () {
    $user = User::factory()->create();
    $workspace = Workspace::factory()->for($user)->create(['title' => 'Work']);

    bindMcpScope($workspace, canWrite: true);

    ConaoServer::actingAs($user)
        ->tools()
        ->assertRegistered([
            GetWorkspaceTool::class,
            ListTaskListsTool::class,
            ListTasksTool::class,
            GetTaskTool::class,
            CreateTaskTool::class,
            UpdateTaskTool::class,
            ChangeTaskStateTool::class,
            MoveTaskTool::class,
            ToggleChecklistItemTool::class,
        ]);
});

test('read tools return only data belonging to the scoped workspace', function () {
    $user = User::factory()->create();
    $personal = Workspace::factory()->for($user)->create(['title' => 'Personal']);
    $work = Workspace::factory()->for($user)->create(['title' => 'Work']);

    $personalList = createTaskListFor($personal, 'Home');
    $personalGroup = createTaskListGroupFor($personalList, 'Kitchen');
    $personalArchived = createTaskListFor($personal, 'Old Home');
    $personalArchived->markAsArchived();

    $workList = createTaskListFor($work, 'Secret Work');
    $workTask = createTaskFor($work, 'Confidential roadmap', $workList);

    $inboxTask = createTaskFor($personal, 'Buy milk');
    $todayTask = createTaskFor($personal, 'Pay rent', $personalList, ['planned_for' => today()->toDateString()]);
    $upcomingTask = createTaskFor($personal, 'Book flights', $personalGroup, ['planned_for' => today()->addDays(4)->toDateString()]);
    $closedTask = createTaskFor($personal, 'Fix sink', $personalList, ['state' => 'closed']);

    bindMcpScope($personal, canWrite: false);

    ConaoServer::actingAs($user)
        ->tool(GetWorkspaceTool::class)
        ->assertOk()
        ->assertSee('Personal')
        ->assertSee('"task_lists_count":1')
        ->assertSee('"archived_task_lists_count":1')
        ->assertSee('"open_tasks_count":3')
        ->assertSee('"inbox_tasks_count":1')
        ->assertDontSee('Work');

    ConaoServer::actingAs($user)
        ->tool(ListTaskListsTool::class)
        ->assertOk()
        ->assertSee('Home')
        ->assertSee('Kitchen')
        ->assertDontSee('Old Home')
        ->assertDontSee('Secret Work');

    ConaoServer::actingAs($user)
        ->tool(ListTaskListsTool::class, ['include_archived' => true])
        ->assertOk()
        ->assertSee('Old Home')
        ->assertDontSee('Secret Work');

    ConaoServer::actingAs($user)
        ->tool(ListTasksTool::class, ['view' => 'inbox'])
        ->assertOk()
        ->assertSee($inboxTask->title)
        ->assertDontSee($todayTask->title)
        ->assertDontSee($workTask->title);

    ConaoServer::actingAs($user)
        ->tool(ListTasksTool::class, ['view' => 'today'])
        ->assertOk()
        ->assertSee($todayTask->title)
        ->assertDontSee($upcomingTask->title);

    ConaoServer::actingAs($user)
        ->tool(ListTasksTool::class, ['view' => 'upcoming'])
        ->assertOk()
        ->assertSee($upcomingTask->title)
        ->assertDontSee($todayTask->title);

    ConaoServer::actingAs($user)
        ->tool(ListTasksTool::class, ['view' => 'closed'])
        ->assertOk()
        ->assertSee($closedTask->title)
        ->assertDontSee($inboxTask->title);

    ConaoServer::actingAs($user)
        ->tool(ListTasksTool::class, ['task_list_id' => $personalList->id])
        ->assertOk()
        ->assertSee($todayTask->title)
        ->assertSee($upcomingTask->title);

    ConaoServer::actingAs($user)
        ->tool(ListTasksTool::class, ['search' => 'flights'])
        ->assertOk()
        ->assertSee($upcomingTask->title)
        ->assertDontSee($inboxTask->title);

    ConaoServer::actingAs($user)
        ->tool(GetTaskTool::class, ['task_id' => $inboxTask->id])
        ->assertOk()
        ->assertSee('Buy milk');

    ConaoServer::actingAs($user)
        ->tool(GetTaskTool::class, ['task_id' => $workTask->id])
        ->assertHasErrors(["Task [{$workTask->id}] was not found in this workspace."]);
});

test('write tools create, update, move, change state, and toggle checklist items strictly within the scoped workspace', function () {
    $user = User::factory()->create();
    $personal = Workspace::factory()->for($user)->create(['title' => 'Personal']);
    $work = Workspace::factory()->for($user)->create(['title' => 'Work']);

    $personalList = createTaskListFor($personal, 'Home');
    $personalGroup = createTaskListGroupFor($personalList, 'Chores');
    $workList = createTaskListFor($work, 'Sprint');
    $workTask = createTaskFor($work, 'Work item', $workList);

    bindMcpScope($personal, canWrite: true);

    // Create task with checklist items and non-normalized date formats
    ConaoServer::actingAs($user)
        ->tool(CreateTaskTool::class, [
            'title' => 'Clean garage',
            'notes' => 'Sort boxes',
            'planned_for' => '2026-12-13T14:30:00Z',
            'deadline' => 'Dec 20, 2026',
            'task_list_id' => $personalList->id,
            'checklist' => [
                ['title' => 'Sweep floor'],
                ['title' => 'Donate old tools', 'state' => 'closed'],
            ],
        ])
        ->assertOk()
        ->assertSee('Clean garage');

    $created = Task::forWorkspace($personal)->where('title', 'Clean garage')->firstOrFail();
    expect($created->parent_list_id)->toBe($personalList->id)
        ->and($created->planned_for)->toBe('2026-12-13')
        ->and($created->deadline)->toBe('2026-12-20')
        ->and($created->checklist)->toHaveCount(2)
        ->and(Str::isUuid($created->checklist[0]['id']))->toBeTrue();

    // Reject creating a task in another workspace's list
    ConaoServer::actingAs($user)
        ->tool(CreateTaskTool::class, [
            'title' => 'Cross workspace',
            'task_list_id' => $workList->id,
        ])
        ->assertHasErrors(["Task list [{$workList->id}] was not found in this workspace."]);

    // Update task with ISO timestamp and verify normalization to Y-m-d
    ConaoServer::actingAs($user)
        ->tool(UpdateTaskTool::class, [
            'task_id' => $created->id,
            'title' => 'Clean entire garage',
            'planned_for' => today()->toIso8601String(),
        ])
        ->assertOk()
        ->assertSee('Clean entire garage');

    expect($created->fresh()->title)->toBe('Clean entire garage')
        ->and($created->fresh()->planned_for)->toBe(today()->toDateString());

    // Toggle checklist item
    $itemId = $created->fresh()->checklist[0]['id'];
    ConaoServer::actingAs($user)
        ->tool(ToggleChecklistItemTool::class, [
            'task_id' => $created->id,
            'item_id' => $itemId,
        ])
        ->assertOk();

    expect($created->fresh()->checklist[0]['state'])->toBe('closed');

    // Move to group, then to Inbox
    ConaoServer::actingAs($user)
        ->tool(MoveTaskTool::class, [
            'task_id' => $created->id,
            'task_list_group_id' => $personalGroup->id,
        ])
        ->assertOk();

    expect($created->fresh()->parent_list_id)->toBe($personalGroup->id);

    ConaoServer::actingAs($user)
        ->tool(MoveTaskTool::class, [
            'task_id' => $created->id,
        ])
        ->assertOk();

    expect($created->fresh()->parent_list_id)->toBeNull();

    // Reject moving into another workspace
    ConaoServer::actingAs($user)
        ->tool(MoveTaskTool::class, [
            'task_id' => $created->id,
            'task_list_id' => $workList->id,
        ])
        ->assertHasErrors(["Task list [{$workList->id}] was not found in this workspace."]);

    // Change state
    ConaoServer::actingAs($user)
        ->tool(ChangeTaskStateTool::class, [
            'task_id' => $created->id,
            'state' => 'closed',
        ])
        ->assertOk();

    expect($created->fresh()->state)->toBe('closed');

    // Reject mutating another workspace's task
    ConaoServer::actingAs($user)
        ->tool(ChangeTaskStateTool::class, [
            'task_id' => $workTask->id,
            'state' => 'closed',
        ])
        ->assertHasErrors(["Task [{$workTask->id}] was not found in this workspace."]);
});
