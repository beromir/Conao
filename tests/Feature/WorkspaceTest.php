<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Models\Archive;
use App\Models\Task;
use App\Models\TaskList;
use App\Models\TaskListGroup;
use App\Models\User;
use App\Models\Workspace;
use App\Support\WorkspaceContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('registering a new user creates a default Personal workspace', function () {
    $response = $this->post('/register', [
        'name' => 'Jane Doe',
        'email' => 'jane@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ]);

    $response->assertRedirect();

    $user = User::where('email', 'jane@example.com')->firstOrFail();

    expect($user->workspaces()->count())->toBe(1)
        ->and($user->workspaces()->first()->title)->toBe('Personal');
});

test('authenticated request auto-creates and stores Personal workspace in session when none exists', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('inbox'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('currentWorkspace.title', 'Personal')
            ->has('workspaces', 1)
        );

    $workspace = $user->workspaces()->firstOrFail();

    expect(session(WorkspaceContext::SESSION_KEY))->toBe($workspace->id);
});

test('stale session workspace id falls back to the first owned workspace', function () {
    $user = User::factory()->create();
    $personal = Workspace::factory()->for($user)->create(['title' => 'Personal']);
    Workspace::factory()->for($user)->create(['title' => 'Work']);

    $this->actingAs($user)
        ->withSession([WorkspaceContext::SESSION_KEY => 999999])
        ->get(route('inbox'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('currentWorkspace.id', $personal->id)
        );

    expect(session(WorkspaceContext::SESSION_KEY))->toBe($personal->id);
});

test('creating a workspace switches session to it and redirects to inbox', function () {
    $user = User::factory()->create();
    Workspace::factory()->for($user)->create(['title' => 'Personal']);

    $this->actingAs($user)
        ->post(route('workspaces.store'), ['title' => 'Work'])
        ->assertRedirect(route('inbox'));

    $work = $user->workspaces()->where('title', 'Work')->firstOrFail();

    expect(session(WorkspaceContext::SESSION_KEY))->toBe($work->id);
});

test('a user can rename their workspace but cannot rename another users workspace', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $workspace = Workspace::factory()->for($owner)->create(['title' => 'Personal']);

    $this->actingAs($owner)
        ->patch(route('workspaces.update', $workspace), ['title' => 'Home'])
        ->assertRedirect();

    expect($workspace->fresh()->title)->toBe('Home');

    $this->actingAs($other)
        ->patch(route('workspaces.update', $workspace), ['title' => 'Hacked'])
        ->assertForbidden();

    expect($workspace->fresh()->title)->toBe('Home');
});

test('switching workspaces preserves global views and redirects to inbox from list pages', function () {
    $user = User::factory()->create();
    $personal = Workspace::factory()->for($user)->create(['title' => 'Personal']);
    $work = Workspace::factory()->for($user)->create(['title' => 'Work']);
    $list = createTaskListFor($personal, 'Errands');

    $this->actingAs($user)
        ->withSession([WorkspaceContext::SESSION_KEY => $personal->id])
        ->from(route('today'))
        ->post(route('workspaces.switch', $work))
        ->assertRedirect(route('today'));

    expect(session(WorkspaceContext::SESSION_KEY))->toBe($work->id);

    $this->actingAs($user)
        ->withSession([WorkspaceContext::SESSION_KEY => $work->id])
        ->from(route('upcoming'))
        ->post(route('workspaces.switch', $personal))
        ->assertRedirect(route('upcoming'));

    $this->actingAs($user)
        ->withSession([WorkspaceContext::SESSION_KEY => $personal->id])
        ->from(route('taskLists.show', $list))
        ->post(route('workspaces.switch', $work))
        ->assertRedirect(route('inbox'));
});

test('a user cannot switch to another users workspace', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $workspace = Workspace::factory()->for($owner)->create(['title' => 'Secret']);

    $this->actingAs($other)
        ->post(route('workspaces.switch', $workspace))
        ->assertForbidden();
});

test('deleting a workspace cascades lists, groups, tasks, and polymorphic archivables', function () {
    $user = User::factory()->create();
    $personal = Workspace::factory()->for($user)->create(['title' => 'Personal']);
    $work = Workspace::factory()->for($user)->create(['title' => 'Work']);

    $list = createTaskListFor($work, 'Client A');
    $list->markAsArchived();
    $group = createTaskListGroupFor($list, 'Phase 1');
    $task = createTaskFor($work, 'Send proposal', $group);

    $keptList = createTaskListFor($personal, 'Groceries');
    $keptList->markAsArchived();

    $this->actingAs($user)
        ->withSession([WorkspaceContext::SESSION_KEY => $work->id])
        ->delete(route('workspaces.destroy', $work))
        ->assertRedirect(route('inbox'));

    expect(Workspace::find($work->id))->toBeNull()
        ->and(TaskList::find($list->id))->toBeNull()
        ->and(TaskListGroup::find($group->id))->toBeNull()
        ->and(Task::find($task->id))->toBeNull()
        ->and(Archive::where('archivable_id', $list->id)->where('archivable_type', TaskList::class)->exists())->toBeFalse()
        ->and(Archive::where('archivable_id', $keptList->id)->where('archivable_type', TaskList::class)->exists())->toBeTrue();

    $this->actingAs($user)
        ->get(route('inbox'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('currentWorkspace.id', $personal->id));
});

test('deleting the last remaining workspace is forbidden', function () {
    $user = User::factory()->create();
    $only = Workspace::factory()->for($user)->create(['title' => 'Personal']);

    $this->actingAs($user)
        ->delete(route('workspaces.destroy', $only))
        ->assertForbidden();

    expect(Workspace::find($only->id))->not->toBeNull();
});

test('viewing a bookmarked task list in another owned workspace switches active workspace cleanly', function () {
    $user = User::factory()->create();
    $personal = Workspace::factory()->for($user)->create(['title' => 'Personal']);
    $work = Workspace::factory()->for($user)->create(['title' => 'Work']);

    createTaskListFor($personal, 'Home');
    $workList = createTaskListFor($work, 'Roadmap');

    $this->actingAs($user)
        ->withSession([WorkspaceContext::SESSION_KEY => $personal->id])
        ->get(route('taskLists.show', $workList))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('currentWorkspace.id', $work->id)
            ->where('taskList.id', $workList->id)
            ->has('taskLists', 1)
            ->where('taskLists.0.id', $workList->id)
        );

    expect(session(WorkspaceContext::SESSION_KEY))->toBe($work->id);
});

test('inertia workspace transitions use SPA redirects and refresh scoped props without full page reloads', function () {
    $user = User::factory()->create();
    $personal = Workspace::factory()->for($user)->create(['title' => 'Personal']);
    $work = Workspace::factory()->for($user)->create(['title' => 'Work']);
    createTaskListFor($personal, 'Home');
    $workList = createTaskListFor($work, 'Roadmap');

    $version = app(HandleInertiaRequests::class)->version(request()) ?? '';

    $this->actingAs($user)
        ->withSession([WorkspaceContext::SESSION_KEY => $personal->id])
        ->withHeader('X-Inertia', 'true')
        ->withHeader('X-Inertia-Version', $version)
        ->withHeader('X-Inertia-Except-Once-Props', "taskLists:{$personal->id}")
        ->post(route('workspaces.switch', $work))
        ->assertRedirect(route('inbox'));

    $this->actingAs($user)
        ->withHeader('X-Inertia', 'true')
        ->withHeader('X-Inertia-Version', $version)
        ->withHeader('X-Inertia-Except-Once-Props', "taskLists:{$personal->id}")
        ->get(route('inbox'))
        ->assertOk()
        ->assertJsonPath('encryptHistory', true)
        ->assertJsonPath('clearHistory', true)
        ->assertJsonPath('props.currentWorkspace.id', $work->id)
        ->assertJsonCount(1, 'props.taskLists')
        ->assertJsonPath('props.taskLists.0.id', $workList->id);

    $this->actingAs($user)
        ->withSession([WorkspaceContext::SESSION_KEY => $personal->id])
        ->withHeader('X-Inertia', 'true')
        ->withHeader('X-Inertia-Version', $version)
        ->post(route('workspaces.store'), ['title' => 'Side Project'])
        ->assertRedirect(route('inbox'));

    $sideProject = $user->workspaces()->where('title', 'Side Project')->firstOrFail();

    $this->actingAs($user)
        ->withHeader('X-Inertia', 'true')
        ->withHeader('X-Inertia-Version', $version)
        ->get(route('inbox'))
        ->assertOk()
        ->assertJsonPath('clearHistory', true)
        ->assertJsonPath('props.currentWorkspace.id', $sideProject->id);

    $this->actingAs($user)
        ->withSession([WorkspaceContext::SESSION_KEY => $sideProject->id])
        ->withHeader('X-Inertia', 'true')
        ->withHeader('X-Inertia-Version', $version)
        ->delete(route('workspaces.destroy', $sideProject))
        ->assertStatus(303)
        ->assertHeader('Location', route('inbox'));

    $this->actingAs($user)
        ->withHeader('X-Inertia', 'true')
        ->withHeader('X-Inertia-Version', $version)
        ->get(route('inbox'))
        ->assertOk()
        ->assertJsonPath('clearHistory', true);

    $this->actingAs($user)
        ->withSession([WorkspaceContext::SESSION_KEY => $personal->id])
        ->withHeader('X-Inertia', 'true')
        ->withHeader('X-Inertia-Version', $version)
        ->withHeader('X-Inertia-Except-Once-Props', "taskLists:{$personal->id}")
        ->get(route('taskLists.show', $workList))
        ->assertOk()
        ->assertJsonPath('encryptHistory', true)
        ->assertJsonPath('clearHistory', true)
        ->assertJsonPath('props.currentWorkspace.id', $work->id)
        ->assertJsonPath('props.taskList.id', $workList->id)
        ->assertJsonCount(1, 'props.taskLists')
        ->assertJsonPath('props.taskLists.0.id', $workList->id);
});

test('deleting a non-current workspace from one of its list pages redirects safely to inbox instead of 404ing', function () {
    $user = User::factory()->create();
    $personal = Workspace::factory()->for($user)->create(['title' => 'Personal']);
    $work = Workspace::factory()->for($user)->create(['title' => 'Work']);
    $workList = createTaskListFor($work, 'Roadmap');

    $this->actingAs($user)
        ->withSession([WorkspaceContext::SESSION_KEY => $personal->id])
        ->from(route('taskLists.show', $workList))
        ->withHeader('X-Inertia', 'true')
        ->delete(route('workspaces.destroy', $work))
        ->assertStatus(303)
        ->assertHeader('Location', route('inbox'));

    expect(Workspace::find($work->id))->toBeNull()
        ->and(session(WorkspaceContext::SESSION_KEY))->toBe($personal->id);
});
