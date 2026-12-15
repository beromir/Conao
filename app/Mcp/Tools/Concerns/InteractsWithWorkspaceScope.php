<?php

namespace App\Mcp\Tools\Concerns;

use App\Models\Task;
use App\Models\TaskList;
use App\Models\TaskListGroup;
use App\Models\User;
use App\Models\Workspace;
use App\Support\McpScope;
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
            'created_at' => $task->created_at?->toIso8601String(),
            'updated_at' => $task->updated_at?->toIso8601String(),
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
