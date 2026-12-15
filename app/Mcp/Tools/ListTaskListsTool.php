<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\InteractsWithWorkspaceScope;
use App\Models\TaskList;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_task_lists')]
#[Description('List task lists (projects) and their groups inside the authorized Conao workspace.')]
#[IsReadOnly]
class ListTaskListsTool extends Tool
{
    use InteractsWithWorkspaceScope;

    public function handle(Request $request): Response|ResponseFactory
    {
        $scope = $this->resolveScope($request);

        if (! $scope) {
            return Response::error('Unauthorized workspace scope.');
        }

        $includeArchived = (bool) $request->get('include_archived', false);

        $query = TaskList::forWorkspace($scope->workspace())
            ->orderBy('title')
            ->withCount('openTasks')
            ->with([
                'archive',
                'taskListGroups' => fn ($q) => $q->orderBy('title')->withCount('openTasks'),
            ]);

        if (! $includeArchived) {
            $query->notArchived();
        }

        $lists = $query->get()
            ->map(fn (TaskList $list): array => $this->formatTaskList($list))
            ->values()
            ->all();

        return Response::structured([
            'task_lists' => $lists,
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'include_archived' => $schema->boolean()
                ->description('Include archived task lists (default: false).'),
        ];
    }
}
