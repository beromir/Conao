<?php

use App\Models\TaskList;
use App\Models\User;
use App\Models\Workspace;
use App\Support\WorkspaceContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('all views isolate tasks and lists strictly to the active workspace', function () {
    $user = User::factory()->create();
    $personal = Workspace::factory()->for($user)->create(['title' => 'Personal']);
    $work = Workspace::factory()->for($user)->create(['title' => 'Work']);

    $personalList = createTaskListFor($personal, 'Home');
    $workList = createTaskListFor($work, 'Sprint');

    $personalArchived = createTaskListFor($personal, 'Old Home');
    $personalArchived->markAsArchived();
    $workArchived = createTaskListFor($work, 'Old Sprint');
    $workArchived->markAsArchived();

    createTaskFor($personal, 'Personal Inbox');
    createTaskFor($work, 'Work Inbox');

    createTaskFor($personal, 'Personal Today', $personalList, ['planned_for' => today()->toDateString()]);
    createTaskFor($work, 'Work Today', $workList, ['planned_for' => today()->toDateString()]);

    createTaskFor($personal, 'Personal Upcoming', $personalList, ['planned_for' => today()->addDays(3)->toDateString()]);
    createTaskFor($work, 'Work Upcoming', $workList, ['planned_for' => today()->addDays(3)->toDateString()]);

    createTaskFor($personal, 'Personal Closed', $personalList, ['state' => 'closed']);
    createTaskFor($work, 'Work Closed', $workList, ['state' => 'closed']);

    $session = [WorkspaceContext::SESSION_KEY => $personal->id];

    $this->actingAs($user)->withSession($session)
        ->get(route('inbox'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('tasks', 1)
            ->where('tasks.0.title', 'Personal Inbox')
            ->has('taskLists', 1)
            ->where('taskLists.0.title', 'Home')
            ->where('currentWorkspace.taskListsCount', 2)
            ->where('currentWorkspace.tasksCount', 4)
        );

    $this->actingAs($user)->withSession($session)
        ->get(route('today'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('tasks', 1)
            ->where('tasks.0.title', 'Personal Today')
        );

    $this->actingAs($user)->withSession($session)
        ->get(route('upcoming'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('tasks', 1)
            ->where('tasks.0.title', 'Personal Upcoming')
        );

    $this->actingAs($user)->withSession($session)
        ->get(route('closedTasks'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('groupedTasks.Today', 1)
            ->where('groupedTasks.Today.0.title', 'Personal Closed')
        );

    $this->actingAs($user)->withSession($session)
        ->get(route('archive'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('archivedTaskLists', 1)
            ->where('archivedTaskLists.0.title', 'Old Home')
        );
});

test('policies block another user from accessing or mutating tasks, lists, and groups', function () {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();

    $ownerWorkspace = Workspace::factory()->for($owner)->create(['title' => 'Personal']);
    $ownerListA = createTaskListFor($ownerWorkspace, 'Private A');
    $ownerListB = createTaskListFor($ownerWorkspace, 'Private B');
    $ownerGroup = createTaskListGroupFor($ownerListA, 'Private Group');
    $ownerTask = createTaskFor($ownerWorkspace, 'Private Task', $ownerListA);

    $this->actingAs($intruder)->get(route('taskLists.show', $ownerListA))->assertForbidden();
    $this->actingAs($intruder)->patch(route('taskLists.update', $ownerListA), ['title' => 'Hacked', 'parentTaskListId' => null])->assertForbidden();
    $this->actingAs($intruder)->delete(route('taskLists.destroy', $ownerListA))->assertForbidden();
    $this->actingAs($intruder)->post('/archive', ['taskListId' => $ownerListA->id])->assertForbidden();
    $this->actingAs($intruder)->post('/unarchive', ['taskListId' => $ownerListA->id])->assertForbidden();
    $this->actingAs($intruder)->post(route('taskLists.merge'), [
        'sourceTaskListId' => $ownerListA->id,
        'targetTaskListId' => $ownerListB->id,
    ])->assertForbidden();

    $this->actingAs($intruder)->patch(route('taskListGroups.update', $ownerGroup), [
        'title' => 'Hacked Group',
        'taskListId' => $ownerListA->id,
    ])->assertForbidden();
    $this->actingAs($intruder)->delete(route('taskListGroups.destroy', $ownerGroup))->assertForbidden();

    $this->actingAs($intruder)->patch(route('tasks.update', $ownerTask), ['title' => 'Hacked Task'])->assertForbidden();
    $this->actingAs($intruder)->delete(route('tasks.destroy', $ownerTask))->assertForbidden();
    $this->actingAs($intruder)->patch(route('tasks.changeState'), ['id' => $ownerTask->id, 'state' => 'closed'])->assertForbidden();
    $this->actingAs($intruder)->patch(route('tasks.move'), [
        'id' => $ownerTask->id,
        'targetType' => TaskList::class,
        'targetId' => $ownerListB->id,
    ])->assertForbidden();
});

test('same-workspace invariants prevent cross-workspace references and parent cycles', function () {
    $user = User::factory()->create();
    $personal = Workspace::factory()->for($user)->create(['title' => 'Personal']);
    $work = Workspace::factory()->for($user)->create(['title' => 'Work']);

    $personalList = createTaskListFor($personal, 'Home');
    $personalChild = createTaskListFor($personal, 'Kitchen', $personalList);
    $workList = createTaskListFor($work, 'Work List');
    $personalGroup = createTaskListGroupFor($personalList, 'Chores');
    $personalTask = createTaskFor($personal, 'Mop floor', $personalList);

    $session = [WorkspaceContext::SESSION_KEY => $personal->id];

    // Creating a list with parent from another workspace fails
    $this->actingAs($user)->withSession($session)
        ->post(route('taskLists.store'), [
            'title' => 'Bad Child',
            'parentTaskListId' => $workList->id,
        ])
        ->assertSessionHasErrors('parentTaskListId');

    // Updating a list to parent itself or a descendant fails
    $this->actingAs($user)->withSession($session)
        ->patch(route('taskLists.update', $personalList), [
            'title' => 'Home',
            'parentTaskListId' => $personalChild->id,
        ])
        ->assertSessionHasErrors('parentTaskListId');

    // Merging lists across workspaces fails
    $this->actingAs($user)->withSession($session)
        ->post(route('taskLists.merge'), [
            'sourceTaskListId' => $personalList->id,
            'targetTaskListId' => $workList->id,
        ])
        ->assertSessionHasErrors('targetTaskListId');

    // Creating or updating a group under a list in another workspace fails
    $this->actingAs($user)->withSession($session)
        ->post(route('taskListGroups.store'), [
            'title' => 'Cross Group',
            'taskListId' => $workList->id,
        ])
        ->assertSessionHasErrors('taskListId');

    $this->actingAs($user)->withSession($session)
        ->patch(route('taskListGroups.update', $personalGroup), [
            'title' => 'Chores',
            'taskListId' => $workList->id,
        ])
        ->assertSessionHasErrors('taskListId');

    // Creating, updating, or moving a task into another workspace's list fails
    $this->actingAs($user)->withSession($session)
        ->post(route('tasks.store'), [
            'title' => 'Cross Task',
            'parentListId' => $workList->id,
            'parentListType' => TaskList::class,
        ])
        ->assertSessionHasErrors('parentListId');

    $this->actingAs($user)->withSession($session)
        ->patch(route('tasks.update', $personalTask), [
            'title' => 'Mop floor',
            'parentListId' => $workList->id,
            'parentListType' => TaskList::class,
        ])
        ->assertSessionHasErrors('parentListId');

    $this->actingAs($user)->withSession($session)
        ->patch(route('tasks.move'), [
            'id' => $personalTask->id,
            'targetType' => TaskList::class,
            'targetId' => $workList->id,
        ])
        ->assertSessionHasErrors('targetId');
});
