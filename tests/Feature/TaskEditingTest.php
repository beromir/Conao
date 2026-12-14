<?php

use App\Models\Task;
use App\Models\TaskList;
use App\Models\TaskListGroup;
use App\Models\User;
use App\Models\Workspace;
use App\Support\WorkspaceContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('storing a task flashes createdTaskId for inline task creation', function () {
    $user = User::factory()->create();
    $workspace = Workspace::factory()->for($user)->create(['title' => 'Personal']);
    $list = createTaskListFor($workspace, 'Weekend Hiking Trip');
    $group = createTaskListGroupFor($list, 'Choose a Trail');

    $session = [WorkspaceContext::SESSION_KEY => $workspace->id];

    $response = $this->actingAs($user)
        ->withSession($session)
        ->from(route('taskLists.show', $list))
        ->post(route('tasks.store'), [
            'title' => 'Check weather forecast',
            'parentListId' => $group->id,
            'parentListType' => TaskListGroup::class,
        ]);

    $task = Task::where('title', 'Check weather forecast')->firstOrFail();

    $response
        ->assertRedirect(route('taskLists.show', $list))
        ->assertSessionHas('createdTaskId', $task->id);

    $this->actingAs($user)
        ->withSession($session)
        ->get(route('taskLists.show', $list))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('flash.createdTaskId', $task->id)
        );
});

test('list, inbox, today, and upcoming views expose parent path metadata for the task drawer', function () {
    $user = User::factory()->create();
    $workspace = Workspace::factory()->for($user)->create(['title' => 'Personal']);
    $list = createTaskListFor($workspace, 'Weekend Hiking Trip');
    $group = createTaskListGroupFor($list, 'Choose a Trail');

    createTaskFor($workspace, 'Inbox task');
    createTaskFor($workspace, 'Direct list task', $list, ['planned_for' => today()->toDateString()]);
    createTaskFor($workspace, 'Group task today', $group, ['planned_for' => today()->toDateString()]);
    createTaskFor($workspace, 'Group task upcoming', $group, ['planned_for' => today()->addDays(2)->toDateString()]);

    $session = [WorkspaceContext::SESSION_KEY => $workspace->id];

    $this->actingAs($user)->withSession($session)
        ->get(route('inbox'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('tasks.0.title', 'Inbox task')
            ->where('tasks.0.listTitle', null)
            ->where('tasks.0.groupTitle', null)
            ->where('tasks.0.taskListId', null)
        );

    $this->actingAs($user)->withSession($session)
        ->get(route('taskLists.show', $list))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('tasks.0.title', 'Direct list task')
            ->where('tasks.0.listTitle', 'Weekend Hiking Trip')
            ->where('tasks.0.groupTitle', null)
            ->where('tasks.0.taskListId', $list->id)
            ->where('taskListGroups.0.tasks.0.listTitle', 'Weekend Hiking Trip')
            ->where('taskListGroups.0.tasks.0.groupTitle', 'Choose a Trail')
            ->where('taskListGroups.0.tasks.0.taskListId', $list->id)
        );

    $this->actingAs($user)->withSession($session)
        ->get(route('today'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('tasks', 2)
            ->where('tasks.0.listTitle', 'Weekend Hiking Trip')
            ->where('tasks.1.listTitle', 'Weekend Hiking Trip')
            ->where('tasks.1.groupTitle', 'Choose a Trail')
            ->where('tasks.1.parentListTitle', 'Choose a Trail')
            ->where('tasks.1.taskListId', $list->id)
        );

    $this->actingAs($user)->withSession($session)
        ->get(route('upcoming'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('tasks', 1)
            ->where('tasks.0.title', 'Group task upcoming')
            ->where('tasks.0.listTitle', 'Weekend Hiking Trip')
            ->where('tasks.0.groupTitle', 'Choose a Trail')
            ->where('tasks.0.parentListTitle', 'Choose a Trail')
            ->where('tasks.0.taskListId', $list->id)
        );
});

test('updating a task saves inline edits to dates, notes, checklist, and parent list', function () {
    $user = User::factory()->create();
    $workspace = Workspace::factory()->for($user)->create(['title' => 'Personal']);
    $listA = createTaskListFor($workspace, 'List A');
    $listB = createTaskListFor($workspace, 'List B');
    $task = createTaskFor($workspace, 'Original title', $listA);

    $itemId = (string) Str::uuid();
    $session = [WorkspaceContext::SESSION_KEY => $workspace->id];

    $this->actingAs($user)->withSession($session)
        ->patch(route('tasks.update', $task), [
            'title' => 'Updated title',
            'plannedFor' => today()->toDateString(),
            'deadline' => today()->addWeek()->toDateString(),
            'notes' => 'Bring water filter.',
            'checklist' => [
                ['id' => $itemId, 'title' => 'Pack boots', 'state' => 'closed'],
            ],
            'parentListId' => $listB->id,
            'parentListType' => TaskList::class,
        ])
        ->assertSessionHasNoErrors();

    $task->refresh();

    expect($task->title)->toBe('Updated title')
        ->and($task->planned_for)->toBe(today()->toDateString())
        ->and($task->deadline)->toBe(today()->addWeek()->toDateString())
        ->and($task->notes)->toBe('Bring water filter.')
        ->and($task->checklist)->toBe([['id' => $itemId, 'title' => 'Pack boots', 'state' => 'closed']])
        ->and($task->parent_list_id)->toBe($listB->id)
        ->and($task->parent_list_type)->toBe(TaskList::class);

    $this->actingAs($user)->withSession($session)
        ->patch(route('tasks.update', $task), [
            'title' => 'Updated title',
            'plannedFor' => '',
            'deadline' => '',
            'notes' => '',
            'checklist' => [],
            'parentListId' => null,
            'parentListType' => null,
        ])
        ->assertSessionHasNoErrors();

    $task->refresh();

    expect($task->planned_for)->toBeNull()
        ->and($task->deadline)->toBeNull()
        ->and($task->notes)->toBeNull()
        ->and($task->checklist)->toBeNull()
        ->and($task->parent_list_id)->toBeNull()
        ->and($task->parent_list_type)->toBeNull();
});
