<?php

use App\Mcp\Servers\ConaoServer;
use App\Mcp\Tools\ChangeTaskStateTool;
use App\Mcp\Tools\CreateTaskListGroupTool;
use App\Mcp\Tools\CreateTaskListTool;
use App\Mcp\Tools\CreateTaskTool;
use App\Mcp\Tools\DeleteTaskListGroupTool;
use App\Mcp\Tools\DeleteTaskListTool;
use App\Mcp\Tools\DeleteTaskTool;
use App\Mcp\Tools\GetTaskTool;
use App\Mcp\Tools\GetWorkspaceTool;
use App\Mcp\Tools\ListTaskListsTool;
use App\Mcp\Tools\ListTasksTool;
use App\Mcp\Tools\MergeTaskListsTool;
use App\Mcp\Tools\MoveTaskTool;
use App\Mcp\Tools\SetTaskListArchivedTool;
use App\Mcp\Tools\ToggleChecklistItemTool;
use App\Mcp\Tools\UpdateTaskListGroupTool;
use App\Mcp\Tools\UpdateTaskListTool;
use App\Mcp\Tools\UpdateTaskTool;
use App\Models\Archive;
use App\Models\Task;
use App\Models\TaskList;
use App\Models\TaskListGroup;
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
    $list = createTaskListFor($workspace, 'Home');
    $secondList = createTaskListFor($workspace, 'Errands');
    $group = createTaskListGroupFor($list, 'Kitchen');
    $task = createTaskFor($workspace, 'Existing task', $list);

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
            DeleteTaskTool::class,
            CreateTaskListTool::class,
            UpdateTaskListTool::class,
            SetTaskListArchivedTool::class,
            MergeTaskListsTool::class,
            DeleteTaskListTool::class,
            CreateTaskListGroupTool::class,
            UpdateTaskListGroupTool::class,
            DeleteTaskListGroupTool::class,
        ]);

    ConaoServer::actingAs($user)
        ->tool(CreateTaskTool::class, ['title' => 'Blocked task'])
        ->assertHasErrors();

    ConaoServer::actingAs($user)
        ->tool(DeleteTaskTool::class, ['task_id' => $task->id])
        ->assertHasErrors();

    ConaoServer::actingAs($user)
        ->tool(CreateTaskListTool::class, ['title' => 'Blocked list'])
        ->assertHasErrors();

    ConaoServer::actingAs($user)
        ->tool(UpdateTaskListTool::class, ['task_list_id' => $list->id, 'title' => 'Renamed'])
        ->assertHasErrors();

    ConaoServer::actingAs($user)
        ->tool(SetTaskListArchivedTool::class, ['task_list_id' => $list->id, 'archived' => true])
        ->assertHasErrors();

    ConaoServer::actingAs($user)
        ->tool(MergeTaskListsTool::class, ['source_task_list_id' => $list->id, 'target_task_list_id' => $secondList->id])
        ->assertHasErrors();

    ConaoServer::actingAs($user)
        ->tool(DeleteTaskListTool::class, ['task_list_id' => $list->id])
        ->assertHasErrors();

    ConaoServer::actingAs($user)
        ->tool(CreateTaskListGroupTool::class, ['title' => 'Blocked group', 'task_list_id' => $list->id])
        ->assertHasErrors();

    ConaoServer::actingAs($user)
        ->tool(UpdateTaskListGroupTool::class, ['task_list_group_id' => $group->id, 'title' => 'Renamed'])
        ->assertHasErrors();

    ConaoServer::actingAs($user)
        ->tool(DeleteTaskListGroupTool::class, ['task_list_group_id' => $group->id])
        ->assertHasErrors();

    expect(Task::count())->toBe(1)
        ->and(TaskList::count())->toBe(2)
        ->and($list->fresh()->isArchived())->toBeFalse()
        ->and(TaskListGroup::count())->toBe(1)
        ->and($group->fresh()->title)->toBe('Kitchen');
});

test('read-write MCP scope exposes all eighteen tools', function () {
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
            DeleteTaskTool::class,
            CreateTaskListTool::class,
            UpdateTaskListTool::class,
            SetTaskListArchivedTool::class,
            MergeTaskListsTool::class,
            DeleteTaskListTool::class,
            CreateTaskListGroupTool::class,
            UpdateTaskListGroupTool::class,
            DeleteTaskListGroupTool::class,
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
        ->assertSee('Buy milk')
        ->assertSee('"task_list_id":null')
        ->assertSee('"task_list_title":null');

    ConaoServer::actingAs($user)
        ->tool(GetTaskTool::class, ['task_id' => $upcomingTask->id])
        ->assertOk()
        ->assertSee('"parent_type":"task_list_group"')
        ->assertSee('"parent_title":"Kitchen"')
        ->assertSee("\"task_list_id\":{$personalList->id}")
        ->assertSee('"task_list_title":"Home"');

    // Pagination metadata and offset slicing in list_tasks
    ConaoServer::actingAs($user)
        ->tool(ListTasksTool::class, ['limit' => 2, 'offset' => 0])
        ->assertOk()
        ->assertSee('"count":2')
        ->assertSee('"total_count":4')
        ->assertSee('"offset":0')
        ->assertSee('"limit":2')
        ->assertSee('"has_more":true');

    ConaoServer::actingAs($user)
        ->tool(ListTasksTool::class, ['limit' => 2, 'offset' => 2])
        ->assertOk()
        ->assertSee('"count":2')
        ->assertSee('"total_count":4')
        ->assertSee('"offset":2')
        ->assertSee('"has_more":false');

    ConaoServer::actingAs($user)
        ->tool(ListTasksTool::class, ['state' => 'canceled'])
        ->assertHasErrors();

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

    // Change state (and reject unsupported canceled state)
    ConaoServer::actingAs($user)
        ->tool(ChangeTaskStateTool::class, [
            'task_id' => $created->id,
            'state' => 'canceled',
        ])
        ->assertHasErrors();

    ConaoServer::actingAs($user)
        ->tool(ChangeTaskStateTool::class, [
            'task_id' => $created->id,
            'state' => 'closed',
        ])
        ->assertOk();

    expect($created->fresh()->state)->toBe('closed');

    // Reject mutating or deleting another workspace's task
    ConaoServer::actingAs($user)
        ->tool(ChangeTaskStateTool::class, [
            'task_id' => $workTask->id,
            'state' => 'closed',
        ])
        ->assertHasErrors(["Task [{$workTask->id}] was not found in this workspace."]);

    ConaoServer::actingAs($user)
        ->tool(DeleteTaskTool::class, [
            'task_id' => $workTask->id,
        ])
        ->assertHasErrors(["Task [{$workTask->id}] was not found in this workspace."]);

    expect($workTask->fresh())->not->toBeNull();

    // Permanently delete task in the scoped workspace
    ConaoServer::actingAs($user)
        ->tool(DeleteTaskTool::class, [
            'task_id' => $created->id,
        ])
        ->assertOk()
        ->assertSee('"deleted":true')
        ->assertSee("\"task_id\":{$created->id}");

    expect(Task::find($created->id))->toBeNull();
});

test('group write tools create, update, move, and delete groups strictly within the scoped workspace', function () {
    $user = User::factory()->create();
    $personal = Workspace::factory()->for($user)->create(['title' => 'Personal']);
    $work = Workspace::factory()->for($user)->create(['title' => 'Work']);

    $homeList = createTaskListFor($personal, 'Home');
    $errandsList = createTaskListFor($personal, 'Errands');
    $workList = createTaskListFor($work, 'Sprint');
    $workGroup = createTaskListGroupFor($workList, 'Backlog');

    bindMcpScope($personal, canWrite: true);

    // Create a group in the scoped workspace
    ConaoServer::actingAs($user)
        ->tool(CreateTaskListGroupTool::class, [
            'title' => 'Kitchen',
            'task_list_id' => $homeList->id,
        ])
        ->assertOk()
        ->assertSee('Kitchen')
        ->assertSee('"task_list_title":"Home"')
        ->assertSee('"open_tasks_count":0');

    $group = TaskListGroup::forWorkspace($personal)->where('title', 'Kitchen')->firstOrFail();
    expect($group->user_id)->toBe($user->id)
        ->and($group->workspace_id)->toBe($personal->id)
        ->and($group->task_list_id)->toBe($homeList->id);

    // Reject creating a group in another workspace's list or with an invalid title
    ConaoServer::actingAs($user)
        ->tool(CreateTaskListGroupTool::class, [
            'title' => 'Cross workspace',
            'task_list_id' => $workList->id,
        ])
        ->assertHasErrors(["Task list [{$workList->id}] was not found in this workspace."]);

    ConaoServer::actingAs($user)
        ->tool(CreateTaskListGroupTool::class, [
            'title' => 'A',
            'task_list_id' => $homeList->id,
        ])
        ->assertHasErrors();

    // Add open and closed tasks to the group
    $openTask = createTaskFor($personal, 'Clean oven', $group);
    $closedTask = createTaskFor($personal, 'Buy soap', $group, ['state' => 'closed']);

    // Rename the group without changing its task list
    ConaoServer::actingAs($user)
        ->tool(UpdateTaskListGroupTool::class, [
            'task_list_group_id' => $group->id,
            'title' => 'Kitchen & Pantry',
        ])
        ->assertOk()
        ->assertSee('Kitchen & Pantry')
        ->assertSee('"open_tasks_count":1');

    expect($group->fresh()->title)->toBe('Kitchen & Pantry')
        ->and($group->fresh()->task_list_id)->toBe($homeList->id);

    // Move the group to another task list in the same workspace
    ConaoServer::actingAs($user)
        ->tool(UpdateTaskListGroupTool::class, [
            'task_list_group_id' => $group->id,
            'task_list_id' => $errandsList->id,
        ])
        ->assertOk()
        ->assertSee('"task_list_title":"Errands"');

    expect($group->fresh()->title)->toBe('Kitchen & Pantry')
        ->and($group->fresh()->task_list_id)->toBe($errandsList->id);

    ConaoServer::actingAs($user)
        ->tool(ListTasksTool::class, ['task_list_id' => $errandsList->id])
        ->assertOk()
        ->assertSee($openTask->title);

    // Reject moving into another workspace's list or updating another workspace's group
    ConaoServer::actingAs($user)
        ->tool(UpdateTaskListGroupTool::class, [
            'task_list_group_id' => $group->id,
            'title' => 'Should not change',
            'task_list_id' => $workList->id,
        ])
        ->assertHasErrors(["Task list [{$workList->id}] was not found in this workspace."]);

    expect($group->fresh()->title)->toBe('Kitchen & Pantry')
        ->and($group->fresh()->task_list_id)->toBe($errandsList->id);

    ConaoServer::actingAs($user)
        ->tool(UpdateTaskListGroupTool::class, [
            'task_list_group_id' => $workGroup->id,
            'title' => 'Hijacked',
        ])
        ->assertHasErrors(["Task list group [{$workGroup->id}] was not found in this workspace."]);

    expect($workGroup->fresh()->title)->toBe('Backlog');

    // Reject deleting another workspace's group
    ConaoServer::actingAs($user)
        ->tool(DeleteTaskListGroupTool::class, [
            'task_list_group_id' => $workGroup->id,
        ])
        ->assertHasErrors(["Task list group [{$workGroup->id}] was not found in this workspace."]);

    expect($workGroup->fresh())->not->toBeNull();

    // Delete the group and verify its tasks are kept and moved to its parent task list
    ConaoServer::actingAs($user)
        ->tool(DeleteTaskListGroupTool::class, [
            'task_list_group_id' => $group->id,
        ])
        ->assertOk()
        ->assertSee('"deleted":true')
        ->assertSee("\"task_list_group_id\":{$group->id}")
        ->assertSee("\"task_list_id\":{$errandsList->id}")
        ->assertSee('"moved_tasks_count":2');

    expect(TaskListGroup::find($group->id))->toBeNull()
        ->and($openTask->fresh()->parent_list_type)->toBe(TaskList::class)
        ->and($openTask->fresh()->parent_list_id)->toBe($errandsList->id)
        ->and($closedTask->fresh()->parent_list_type)->toBe(TaskList::class)
        ->and($closedTask->fresh()->parent_list_id)->toBe($errandsList->id);
});

test('task list write tools create, update, archive, merge, and delete lists strictly within the scoped workspace', function () {
    $user = User::factory()->create();
    $personal = Workspace::factory()->for($user)->create(['title' => 'Personal']);
    $work = Workspace::factory()->for($user)->create(['title' => 'Work']);

    $workList = createTaskListFor($work, 'Secret Work');

    bindMcpScope($personal, canWrite: true);

    // Create top-level and nested task lists
    ConaoServer::actingAs($user)
        ->tool(CreateTaskListTool::class, ['title' => 'Projects'])
        ->assertOk()
        ->assertSee('Projects')
        ->assertSee('"parent_task_list_id":null');

    $projects = TaskList::forWorkspace($personal)->where('title', 'Projects')->firstOrFail();

    ConaoServer::actingAs($user)
        ->tool(CreateTaskListTool::class, [
            'title' => 'Renovation',
            'parent_task_list_id' => $projects->id,
        ])
        ->assertOk()
        ->assertSee('Renovation')
        ->assertSee("\"parent_task_list_id\":{$projects->id}");

    $renovation = TaskList::forWorkspace($personal)->where('title', 'Renovation')->firstOrFail();

    // Reject creating a list under another workspace's list
    ConaoServer::actingAs($user)
        ->tool(CreateTaskListTool::class, [
            'title' => 'Cross workspace',
            'parent_task_list_id' => $workList->id,
        ])
        ->assertHasErrors(["Task list [{$workList->id}] was not found in this workspace."]);

    // Update: rename only, reject circular hierarchy, then promote back to top-level
    ConaoServer::actingAs($user)
        ->tool(UpdateTaskListTool::class, [
            'task_list_id' => $renovation->id,
            'title' => 'Home Renovation',
        ])
        ->assertOk()
        ->assertSee('Home Renovation');

    expect($renovation->fresh()->title)->toBe('Home Renovation')
        ->and($renovation->fresh()->parent_task_list_id)->toBe($projects->id);

    ConaoServer::actingAs($user)
        ->tool(UpdateTaskListTool::class, [
            'task_list_id' => $projects->id,
            'parent_task_list_id' => $renovation->id,
        ])
        ->assertHasErrors(['Cannot set parent_task_list_id because it would create a circular hierarchy.']);

    ConaoServer::actingAs($user)
        ->tool(UpdateTaskListTool::class, [
            'task_list_id' => $renovation->id,
            'parent_task_list_id' => null,
        ])
        ->assertOk()
        ->assertSee('"parent_task_list_id":null');

    expect($renovation->fresh()->parent_task_list_id)->toBeNull();

    // Archive and unarchive idempotently; reject cross-workspace list
    ConaoServer::actingAs($user)
        ->tool(SetTaskListArchivedTool::class, [
            'task_list_id' => $renovation->id,
            'archived' => true,
        ])
        ->assertOk()
        ->assertSee('"is_archived":true');

    ConaoServer::actingAs($user)
        ->tool(SetTaskListArchivedTool::class, [
            'task_list_id' => $renovation->id,
            'archived' => true,
        ])
        ->assertOk()
        ->assertSee('"is_archived":true');

    expect($renovation->fresh()->isArchived())->toBeTrue();

    ConaoServer::actingAs($user)
        ->tool(SetTaskListArchivedTool::class, [
            'task_list_id' => $renovation->id,
            'archived' => false,
        ])
        ->assertOk()
        ->assertSee('"is_archived":false');

    expect($renovation->fresh()->isArchived())->toBeFalse();

    ConaoServer::actingAs($user)
        ->tool(SetTaskListArchivedTool::class, [
            'task_list_id' => $workList->id,
            'archived' => true,
        ])
        ->assertHasErrors(["Task list [{$workList->id}] was not found in this workspace."]);

    // Merge source list into target list (preserving direct tasks, groups + their tasks, and unparenting child lists)
    $sourceDirectTask = createTaskFor($personal, 'Paint hallway', $renovation);
    $sourceGroup = createTaskListGroupFor($renovation, 'Bathroom');
    $sourceGroupedTask = createTaskFor($personal, 'Order tiles', $sourceGroup);
    $childOfSource = createTaskListFor($personal, 'Garden', $renovation);

    ConaoServer::actingAs($user)
        ->tool(MergeTaskListsTool::class, [
            'source_task_list_id' => $renovation->id,
            'target_task_list_id' => $renovation->id,
        ])
        ->assertHasErrors(['Source and target task lists must be different.']);

    ConaoServer::actingAs($user)
        ->tool(MergeTaskListsTool::class, [
            'source_task_list_id' => $renovation->id,
            'target_task_list_id' => $workList->id,
        ])
        ->assertHasErrors(["Task list [{$workList->id}] was not found in this workspace."]);

    ConaoServer::actingAs($user)
        ->tool(MergeTaskListsTool::class, [
            'source_task_list_id' => $renovation->id,
            'target_task_list_id' => $projects->id,
        ])
        ->assertOk()
        ->assertSee("\"deleted_task_list_id\":{$renovation->id}")
        ->assertSee('"moved_tasks_count":1')
        ->assertSee('"moved_groups_count":1')
        ->assertSee('"open_tasks_count":2');

    expect(TaskList::find($renovation->id))->toBeNull()
        ->and($sourceDirectTask->fresh()->parent_list_type)->toBe(TaskList::class)
        ->and($sourceDirectTask->fresh()->parent_list_id)->toBe($projects->id)
        ->and($sourceGroup->fresh()->task_list_id)->toBe($projects->id)
        ->and($sourceGroupedTask->fresh()->parent_list_type)->toBe(TaskListGroup::class)
        ->and($sourceGroupedTask->fresh()->parent_list_id)->toBe($sourceGroup->id)
        ->and($childOfSource->fresh()->parent_task_list_id)->toBeNull();

    // Delete task list moves direct and grouped tasks to Inbox, promotes child lists, and cleans up groups and archive records
    $nestedChild = createTaskListFor($personal, 'Sub-project', $projects);
    $projects->markAsArchived();

    ConaoServer::actingAs($user)
        ->tool(DeleteTaskListTool::class, [
            'task_list_id' => $workList->id,
        ])
        ->assertHasErrors(["Task list [{$workList->id}] was not found in this workspace."]);

    ConaoServer::actingAs($user)
        ->tool(DeleteTaskListTool::class, [
            'task_list_id' => $projects->id,
        ])
        ->assertOk()
        ->assertSee('"deleted":true')
        ->assertSee("\"task_list_id\":{$projects->id}")
        ->assertSee('"moved_tasks_count":2')
        ->assertSee('"deleted_groups_count":1');

    expect(TaskList::find($projects->id))->toBeNull()
        ->and(TaskListGroup::find($sourceGroup->id))->toBeNull()
        ->and(Archive::where('archivable_type', TaskList::class)->where('archivable_id', $projects->id)->exists())->toBeFalse()
        ->and($sourceDirectTask->fresh()->parent_list_id)->toBeNull()
        ->and($sourceDirectTask->fresh()->parent_list_type)->toBeNull()
        ->and($sourceGroupedTask->fresh()->parent_list_id)->toBeNull()
        ->and($sourceGroupedTask->fresh()->parent_list_type)->toBeNull()
        ->and($nestedChild->fresh()->parent_task_list_id)->toBeNull();
});
