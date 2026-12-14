<?php

namespace App\Http\Controllers;

use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Requests\MergeTaskListsRequest;
use App\Http\Requests\StoreTaskListRequest;
use App\Http\Requests\UpdateTaskListRequest;
use App\Models\Task;
use App\Models\TaskList;
use App\Models\TaskListGroup;
use App\Support\WorkspaceContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class TaskListController extends Controller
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

    public function store(StoreTaskListRequest $request)
    {
        $validated = $request->validated();
        $workspace = $this->workspaceContext->resolve($request);

        $parentTaskListId = $validated['parentTaskListId'] ?? null;

        if ($parentTaskListId !== null) {
            $parentExists = TaskList::forWorkspace($workspace)
                ->whereKey($parentTaskListId)
                ->exists();

            if (! $parentExists) {
                throw ValidationException::withMessages([
                    'parentTaskListId' => 'The selected parent list does not belong to this workspace.',
                ]);
            }
        }

        $taskList = new TaskList;

        $taskList->title = $validated['title'];
        $taskList->user_id = $workspace->user_id;
        $taskList->workspace_id = $workspace->id;
        $taskList->parent_task_list_id = $parentTaskListId;

        $taskList->save();

        return Redirect::route('taskLists.show', $taskList);
    }

    public function show(Request $request, TaskList $taskList)
    {
        Gate::authorize('view', $taskList);

        if ($this->workspaceContext->resolve($request)?->id !== $taskList->workspace_id) {
            $workspace = $taskList->workspace;
            $this->workspaceContext->set($request, $workspace);

            if ($request->header('X-Inertia')) {
                return Inertia::location($request->fullUrl());
            }

            Inertia::share('taskLists', HandleInertiaRequests::taskListsOnceProp($workspace, fresh: true));
        }

        return Inertia::render('taskLists/Show', [
            'taskList' => $taskList->getData(),
            'tasks' => $taskList->tasks()
                ->orderBy('created_at', 'desc')
                ->where('workspace_id', $taskList->workspace_id)
                ->get()
                ->transform(fn (Task $task) => $task->getData([
                    'listTitle' => $taskList->title,
                    'groupTitle' => null,
                    'taskListId' => $taskList->id,
                ])),
            'taskListGroups' => $taskList->taskListGroups()
                ->orderBy('title')
                ->where('workspace_id', $taskList->workspace_id)
                ->get()
                ->transform(fn (TaskListGroup $taskListGroup) => $taskListGroup->getData([
                    'tasks' => $taskListGroup->tasks()
                        ->orderBy('created_at', 'desc')
                        ->where('workspace_id', $taskList->workspace_id)
                        ->get()
                        ->transform(fn (Task $task) => $task->getData([
                            'listTitle' => $taskList->title,
                            'groupTitle' => $taskListGroup->title,
                            'taskListId' => $taskList->id,
                        ])),
                ])),
        ]);
    }

    public function edit(TaskList $taskList)
    {
        //
    }

    public function update(UpdateTaskListRequest $request, TaskList $taskList)
    {
        Gate::authorize('update', $taskList);

        $validated = $request->validated();
        $parentTaskListId = $validated['parentTaskListId'] ?? null;

        if ($parentTaskListId !== null) {
            $parent = TaskList::where('workspace_id', $taskList->workspace_id)
                ->find($parentTaskListId);

            if (! $parent || $this->createsCycle($taskList, $parent)) {
                throw ValidationException::withMessages([
                    'parentTaskListId' => 'The selected parent list is invalid for this workspace.',
                ]);
            }
        }

        $taskList->title = $validated['title'];
        $taskList->parent_task_list_id = $parentTaskListId;

        $taskList->save();
    }

    public function destroy(TaskList $taskList)
    {
        Gate::authorize('delete', $taskList);

        foreach ($taskList->tasks as $task) {
            $task->parentList()->dissociate();
            $task->save();
        }

        $taskList->unarchive();
        $taskList->delete();

        return Redirect::route('inbox');
    }

    public function mergeTaskLists(MergeTaskListsRequest $request)
    {
        $validated = $request->validated();

        $sourceTaskList = TaskList::findOrFail($validated['sourceTaskListId']);
        $targetTaskList = TaskList::findOrFail($validated['targetTaskListId']);

        Gate::authorize('update', $sourceTaskList);
        Gate::authorize('update', $targetTaskList);

        if ($sourceTaskList->id === $targetTaskList->id || $sourceTaskList->workspace_id !== $targetTaskList->workspace_id) {
            throw ValidationException::withMessages([
                'targetTaskListId' => 'Both lists must belong to the same workspace.',
            ]);
        }

        foreach ($sourceTaskList->tasks as $task) {
            $task->parentList()->associate($targetTaskList);
            $task->save();
        }

        $sourceTaskList->unarchive();
        $sourceTaskList->delete();

        return to_route('taskLists.show', $targetTaskList->id);
    }

    private function createsCycle(TaskList $taskList, TaskList $candidateParent): bool
    {
        $visited = [$taskList->id];
        $cursor = $candidateParent;

        while ($cursor !== null) {
            if (in_array($cursor->id, $visited, true)) {
                return true;
            }

            $visited[] = $cursor->id;
            $cursor = $cursor->parent_task_list_id
                ? TaskList::find($cursor->parent_task_list_id)
                : null;
        }

        return false;
    }
}
