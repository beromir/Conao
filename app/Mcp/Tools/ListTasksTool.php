<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\InteractsWithWorkspaceScope;
use App\Models\Task;
use App\Models\TaskList;
use App\Models\TaskListGroup;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_tasks')]
#[Description('List and filter tasks inside the authorized Conao workspace by view (inbox, today, upcoming, closed, all), list, group, state, or search query.')]
#[IsReadOnly]
class ListTasksTool extends Tool
{
    use InteractsWithWorkspaceScope;

    public function handle(Request $request): Response|ResponseFactory
    {
        $scope = $this->resolveScope($request);

        if (! $scope) {
            return Response::error('Unauthorized workspace scope.');
        }

        $validated = $request->validate([
            'view' => ['nullable', 'string', 'in:inbox,today,upcoming,closed,all'],
            'task_list_id' => ['nullable', 'integer'],
            'task_list_group_id' => ['nullable', 'integer'],
            'state' => ['nullable', 'string', 'in:open,closed,canceled'],
            'search' => ['nullable', 'string', 'max:255'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
            'offset' => ['nullable', 'integer', 'min:0'],
        ]);

        $workspace = $scope->workspace();
        $view = $validated['view'] ?? 'all';
        $limit = (int) ($validated['limit'] ?? 50);
        $offset = (int) ($validated['offset'] ?? 0);

        $query = Task::forWorkspace($workspace)->withParentPath();

        match ($view) {
            'inbox' => $query->whereNull('parent_list_id')->whereNull('parent_list_type')->orderByDesc('created_at'),
            'today' => $query->where(function (Builder $q): void {
                $q->whereDate('planned_for', '<=', today())
                    ->orWhereDate('deadline', '<=', today());
            })->oldest('planned_for')->oldest('deadline'),
            'upcoming' => $query->where(function (Builder $q): void {
                $q->whereDate('planned_for', '>', today())
                    ->orWhereDate('deadline', '>', today());
            })->oldest('planned_for')->oldest('deadline'),
            'closed' => $query->where('state', 'closed')->orderByDesc('updated_at'),
            default => $query->orderByDesc('created_at'),
        };

        $parent = $this->resolveParentContainer(
            $workspace,
            isset($validated['task_list_id']) ? (int) $validated['task_list_id'] : null,
            isset($validated['task_list_group_id']) ? (int) $validated['task_list_group_id'] : null,
        );

        if ($parent instanceof Response) {
            return $parent;
        }

        if ($parent instanceof TaskList) {
            $groupIds = $parent->taskListGroups()->pluck('id');

            $query->where(function (Builder $q) use ($parent, $groupIds): void {
                $q->where(function (Builder $direct) use ($parent): void {
                    $direct->where('parent_list_type', TaskList::class)
                        ->where('parent_list_id', $parent->id);
                });

                if ($groupIds->isNotEmpty()) {
                    $q->orWhere(function (Builder $grouped) use ($groupIds): void {
                        $grouped->where('parent_list_type', TaskListGroup::class)
                            ->whereIn('parent_list_id', $groupIds);
                    });
                }
            });
        } elseif ($parent instanceof TaskListGroup) {
            $query->where('parent_list_type', TaskListGroup::class)
                ->where('parent_list_id', $parent->id);
        }

        if (isset($validated['state'])) {
            $query->where('state', $validated['state']);
        }

        if (! empty($validated['search'])) {
            $term = '%'.$validated['search'].'%';
            $query->where(function (Builder $q) use ($term): void {
                $q->where('title', 'like', $term)
                    ->orWhere('notes', 'like', $term);
            });
        }

        $totalCount = (clone $query)->count();

        $tasks = $query->offset($offset)
            ->limit($limit)
            ->get()
            ->map(fn (Task $task): array => $this->formatTask($task))
            ->values()
            ->all();

        return Response::structured([
            'tasks' => $tasks,
            'count' => count($tasks),
            'total_count' => $totalCount,
            'offset' => $offset,
            'limit' => $limit,
            'has_more' => ($offset + count($tasks)) < $totalCount,
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'view' => $schema->string()
                ->enum(['inbox', 'today', 'upcoming', 'closed', 'all'])
                ->description('Filter tasks by Conao view (default: all).'),
            'task_list_id' => $schema->integer()
                ->description('Filter tasks belonging to a specific task list (including tasks in its groups).'),
            'task_list_group_id' => $schema->integer()
                ->description('Filter tasks belonging to a specific task list group.'),
            'state' => $schema->string()
                ->enum(['open', 'closed', 'canceled'])
                ->description('Filter by task state.'),
            'search' => $schema->string()
                ->description('Case-insensitive substring search across task title and notes.'),
            'limit' => $schema->integer()
                ->description('Maximum number of tasks to return (1-100, default: 50).'),
            'offset' => $schema->integer()
                ->description('Number of tasks to skip for pagination (default: 0).'),
        ];
    }
}
