<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTaskListGroupRequest;
use App\Http\Requests\UpdateTaskListGroupRequest;
use App\Models\Task;
use App\Models\TaskList;
use App\Models\TaskListGroup;
use App\Support\WorkspaceContext;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class TaskListGroupController extends Controller
{
    public function __construct(
        private WorkspaceContext $workspaceContext,
    ) {}

    public function index()
    {
        //
    }

    public function create()
    {
        //
    }

    public function store(StoreTaskListGroupRequest $request)
    {
        $validated = $request->validated();
        $workspace = $this->workspaceContext->resolve($request);

        $taskList = TaskList::forWorkspace($workspace)->find($validated['taskListId']);

        if (! $taskList) {
            throw ValidationException::withMessages([
                'taskListId' => 'The selected list does not belong to this workspace.',
            ]);
        }

        Gate::authorize('update', $taskList);

        $taskListGroup = TaskListGroup::make();

        $taskListGroup->title = $validated['title'];
        $taskListGroup->user_id = $workspace->user_id;
        $taskListGroup->workspace_id = $workspace->id;
        $taskListGroup->task_list_id = $taskList->id;

        $taskListGroup->save();
    }

    public function show(TaskListGroup $taskListGroup)
    {
        //
    }

    public function edit(TaskListGroup $taskListGroup)
    {
        //
    }

    public function update(UpdateTaskListGroupRequest $request, TaskListGroup $taskListGroup)
    {
        Gate::authorize('update', $taskListGroup);

        $validated = $request->validated();

        $taskList = TaskList::where('workspace_id', $taskListGroup->workspace_id)
            ->find($validated['taskListId']);

        if (! $taskList) {
            throw ValidationException::withMessages([
                'taskListId' => 'The selected list does not belong to this workspace.',
            ]);
        }

        $taskListGroup->title = $validated['title'];
        $taskListGroup->task_list_id = $taskList->id;

        $taskListGroup->save();
    }

    public function destroy(TaskListGroup $taskListGroup)
    {
        Gate::authorize('delete', $taskListGroup);

        $taskList = $taskListGroup->taskList;

        /** @var Task $task */
        foreach ($taskListGroup->tasks as $task) {
            $task->parentList()->associate($taskList);

            $task->save();
        }

        $taskListGroup->delete();
    }
}
