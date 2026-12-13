<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\InteractsWithWorkspaceScope;
use App\Models\Task;
use App\Models\TaskList;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_workspace')]
#[Description('Get details and task/list counts for the authorized Conao workspace.')]
#[IsReadOnly]
class GetWorkspaceTool extends Tool
{
    use InteractsWithWorkspaceScope;

    public function handle(Request $request): Response|ResponseFactory
    {
        $scope = $this->resolveScope($request);

        if (! $scope) {
            return Response::error('Unauthorized workspace scope.');
        }

        $workspace = $scope->workspace();

        return Response::structured([
            'workspace' => [
                'id' => $workspace->id,
                'title' => $workspace->title,
                'can_write' => $scope->canWrite(),
                'task_lists_count' => TaskList::forWorkspace($workspace)->notArchived()->count(),
                'archived_task_lists_count' => TaskList::forWorkspace($workspace)->archived()->count(),
                'open_tasks_count' => Task::forWorkspace($workspace)->where('state', 'open')->count(),
                'inbox_tasks_count' => Task::forWorkspace($workspace)
                    ->where('state', 'open')
                    ->whereNull('parent_list_id')
                    ->whereNull('parent_list_type')
                    ->count(),
            ],
        ]);
    }
}
