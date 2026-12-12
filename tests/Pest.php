<?php

use App\Models\Task;
use App\Models\TaskList;
use App\Models\TaskListGroup;
use App\Models\Workspace;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(TestCase::class)
 // ->use(Illuminate\Foundation\Testing\RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

function createTaskListFor(Workspace $workspace, string $title = 'List', ?TaskList $parent = null): TaskList
{
    $list = new TaskList;
    $list->title = $title;
    $list->user_id = $workspace->user_id;
    $list->workspace_id = $workspace->id;
    $list->parent_task_list_id = $parent?->id;
    $list->save();

    return $list;
}

function createTaskListGroupFor(TaskList $taskList, string $title = 'Group'): TaskListGroup
{
    $group = new TaskListGroup;
    $group->title = $title;
    $group->user_id = $taskList->user_id;
    $group->workspace_id = $taskList->workspace_id;
    $group->task_list_id = $taskList->id;
    $group->save();

    return $group;
}

function createTaskFor(Workspace $workspace, string $title = 'Task', TaskList|TaskListGroup|null $parent = null, array $attributes = []): Task
{
    $task = new Task;
    $task->title = $title;
    $task->user_id = $workspace->user_id;
    $task->workspace_id = $workspace->id;
    $task->state = $attributes['state'] ?? 'open';
    $task->planned_for = $attributes['planned_for'] ?? null;
    $task->deadline = $attributes['deadline'] ?? null;

    if ($parent) {
        $task->parentList()->associate($parent);
    }

    $task->save();

    return $task;
}
