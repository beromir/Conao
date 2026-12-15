<?php

namespace App\Mcp\Tools\Concerns;

use App\Models\Task;
use App\Models\TaskList;
use App\Models\TaskListGroup;
use App\Models\User;
use App\Models\Workspace;
use App\Support\McpScope;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;

trait InteractsWithWorkspaceScope
{
    protected function resolveScope(Request $request): ?McpScope
    {
        $scope = app(McpScope::class);

        if ($scope->isResolved()) {
            return $scope;
        }

        $user = $request->user('api') ?? $request->user();

        if (! $user instanceof User) {
            return null;
        }

        return $scope->resolveForUser($user);
    }

    protected function resolveWritePermission(): bool
    {
        $scope = app(McpScope::class);

        if (! $scope->isResolved()) {
            $user = auth('api')->user() ?? auth()->user();

            if ($user instanceof User) {
                $scope->resolveForUser($user);
            }
        }

        return $scope->canWrite();
    }

    protected function loadTaskParentPath(Task $task): void
    {
        $task->load(['parentList' => fn (MorphTo $morphTo) => $morphTo->morphWith([
            TaskListGroup::class => ['taskList'],
        ])]);
    }

    protected function loadTaskListDetails(TaskList $list): void
    {
        $list->loadCount('openTasks')
            ->load([
                'archive',
                'taskListGroups' => fn ($q) => $q->orderBy('title')->withCount('openTasks'),
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatTask(Task $task): array
    {
        $parentList = $task->parentList;

        $parentType = match ($task->parent_list_type) {
            TaskList::class => 'task_list',
            TaskListGroup::class => 'task_list_group',
            default => 'inbox',
        };

        [$taskListId, $taskListTitle] = match (true) {
            $parentList instanceof TaskListGroup => [$parentList->task_list_id, $parentList->taskList?->title],
            $parentList instanceof TaskList => [$parentList->id, $parentList->title],
            default => [null, null],
        };

        return [
            'id' => $task->id,
            'title' => $task->title,
            'state' => $task->state,
            'planned_for' => $task->planned_for,
            'deadline' => $task->deadline,
            'notes' => $task->notes,
            'checklist' => $task->checklist ?? [],
            'parent_type' => $parentType,
            'parent_id' => $task->parent_list_id,
            'parent_title' => $parentList?->title,
            'task_list_id' => $taskListId,
            'task_list_title' => $taskListTitle,
            'created_at' => $task->created_at?->toIso8601String(),
            'updated_at' => $task->updated_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatTaskList(TaskList $list): array
    {
        $groups = $list->relationLoaded('taskListGroups')
            ? $list->taskListGroups
            : $list->taskListGroups()->orderBy('title')->withCount('openTasks')->get();

        $directOpenCount = (int) ($list->open_tasks_count ?? $list->openTasks()->count());

        return [
            'id' => $list->id,
            'title' => $list->title,
            'parent_task_list_id' => $list->parent_task_list_id,
            'is_archived' => $list->relationLoaded('archive') ? $list->archive !== null : $list->isArchived(),
            'open_tasks_count' => $directOpenCount + (int) $groups->sum('open_tasks_count'),
            'groups' => $groups->map(fn (TaskListGroup $group): array => [
                'id' => $group->id,
                'title' => $group->title,
                'open_tasks_count' => (int) ($group->open_tasks_count ?? 0),
            ])->values()->all(),
            'created_at' => $list->created_at?->toIso8601String(),
            'updated_at' => $list->updated_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatTaskListGroup(TaskListGroup $group): array
    {
        return [
            'id' => $group->id,
            'title' => $group->title,
            'task_list_id' => $group->task_list_id,
            'task_list_title' => $group->taskList?->title,
            'open_tasks_count' => (int) ($group->open_tasks_count ?? $group->openTasks()->count()),
            'created_at' => $group->created_at?->toIso8601String(),
            'updated_at' => $group->updated_at?->toIso8601String(),
        ];
    }

    protected function resolveParentContainer(Workspace $workspace, ?int $taskListId, ?int $taskListGroupId): TaskList|TaskListGroup|Response|null
    {
        if ($taskListId !== null && $taskListGroupId !== null) {
            return Response::error('Specify either task_list_id or task_list_group_id, not both.');
        }

        if ($taskListId !== null) {
            return $this->findWorkspaceTaskList($workspace, $taskListId);
        }

        if ($taskListGroupId !== null) {
            return $this->findWorkspaceTaskListGroup($workspace, $taskListGroupId);
        }

        return null;
    }

    protected function findWorkspaceTaskList(Workspace $workspace, int $taskListId): TaskList|Response
    {
        $list = TaskList::forWorkspace($workspace)->find($taskListId);

        return $list ?? Response::error("Task list [{$taskListId}] was not found in this workspace.");
    }

    protected function findWorkspaceTaskListGroup(Workspace $workspace, int $taskListGroupId): TaskListGroup|Response
    {
        $group = TaskListGroup::forWorkspace($workspace)->find($taskListGroupId);

        return $group ?? Response::error("Task list group [{$taskListGroupId}] was not found in this workspace.");
    }

    protected function findWorkspaceTask(Workspace $workspace, int $taskId): Task|Response
    {
        $task = Task::forWorkspace($workspace)->find($taskId);

        return $task ?? Response::error("Task [{$taskId}] was not found in this workspace.");
    }

    protected function taskListCreatesCycle(Workspace $workspace, TaskList $taskList, TaskList $candidateParent): bool
    {
        $visited = [$taskList->id];
        $cursor = $candidateParent;

        while ($cursor !== null) {
            if (in_array($cursor->id, $visited, true)) {
                return true;
            }

            $visited[] = $cursor->id;
            $cursor = $cursor->parent_task_list_id
                ? TaskList::forWorkspace($workspace)->find($cursor->parent_task_list_id)
                : null;
        }

        return false;
    }

    protected function normalizeDate(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return Carbon::parse($value)->toDateString();
    }

    /**
     * @param  array<int, array<string, mixed>>|null  $items
     * @return array<int, array{id: string, title: string, state: string}>|null
     */
    protected function normalizeChecklist(?array $items): ?array
    {
        if (empty($items)) {
            return null;
        }

        return array_values(array_map(function (array $item): array {
            $id = isset($item['id']) && is_string($item['id']) && Str::isUuid($item['id'])
                ? $item['id']
                : (string) Str::uuid();

            $rawState = $item['state'] ?? 'open';
            $state = in_array($rawState, ['open', 'closed'], true)
                ? $rawState
                : 'open';

            return [
                'id' => $id,
                'title' => (string) $item['title'],
                'state' => $state,
            ];
        }, $items));
    }
}
