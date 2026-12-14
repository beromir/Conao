<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Models\Task;
use App\Models\TaskList;
use App\Models\TaskListGroup;
use App\Support\WorkspaceContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TaskController extends Controller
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

    public function store(StoreTaskRequest $request)
    {
        $validated = $request->validated();
        $workspace = $this->workspaceContext->resolve($request);

        $task = Task::make();
        $task->user_id = $workspace->user_id;
        $task->workspace_id = $workspace->id;

        $this->fillAndSave($task, $validated);

        return back()->with('createdTaskId', $task->id);
    }

    public function show(Task $task)
    {
        //
    }

    public function edit(Task $task)
    {
        //
    }

    public function update(UpdateTaskRequest $request, Task $task)
    {
        Gate::authorize('update', $task);

        $this->fillAndSave($task, $request->validated());
    }

    public function destroy(Task $task)
    {
        Gate::authorize('delete', $task);

        $task->delete();
    }

    public function changeState(Request $request)
    {
        $validated = $request->validate([
            'id' => 'required|exists:App\Models\Task,id',
            'state' => ['required', Rule::in(['open', 'closed'])],
        ]);

        $task = Task::findOrFail($validated['id']);

        Gate::authorize('changeState', $task);

        $task->state = $validated['state'];
        $task->save();
    }

    public function move(Request $request)
    {
        $validated = $request->validate([
            'id' => ['required', 'exists:App\Models\Task,id'],
            'targetType' => ['required', 'string', Rule::in([TaskList::class, TaskListGroup::class])],
            'targetId' => ['required', 'integer'],
        ]);

        $task = Task::findOrFail($validated['id']);

        Gate::authorize('move', $task);

        $targetList = $this->findParentListInWorkspace(
            $validated['targetType'],
            $validated['targetId'],
            $task->workspace_id,
            'targetId',
        );

        $task->parentList()->associate($targetList);
        $task->save();
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function fillAndSave(Task $task, array $validated): void
    {
        $task->title = $validated['title'];
        $task->planned_for = $validated['plannedFor'] ?? null;
        $task->deadline = $validated['deadline'] ?? null;
        $task->checklist = empty($validated['checklist']) ? null : $validated['checklist'];
        $task->notes = $validated['notes'] ?? null;

        $parentListId = $validated['parentListId'] ?? null;
        $parentListType = $validated['parentListType'] ?? null;

        if ($parentListId && $parentListType) {
            $list = $this->findParentListInWorkspace($parentListType, $parentListId, $task->workspace_id);
            $task->parentList()->associate($list);
        } else {
            $task->parentList()->dissociate();
        }

        $task->save();
    }

    private function findParentListInWorkspace(
        string $parentListType,
        int $parentListId,
        int $workspaceId,
        string $errorKey = 'parentListId',
    ): TaskList|TaskListGroup {
        /** @var TaskList|TaskListGroup|null $list */
        $list = $parentListType::where('workspace_id', $workspaceId)->find($parentListId);

        if (! $list) {
            throw ValidationException::withMessages([
                $errorKey => 'The selected list does not belong to this workspace.',
            ]);
        }

        return $list;
    }
}
