<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\InteractsWithWorkspaceScope;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_task')]
#[Description('Get full details for a single task by ID inside the authorized Conao workspace.')]
#[IsReadOnly]
class GetTaskTool extends Tool
{
    use InteractsWithWorkspaceScope;

    public function handle(Request $request): Response|ResponseFactory
    {
        $scope = $this->resolveScope($request);

        if (! $scope) {
            return Response::error('Unauthorized workspace scope.');
        }

        $validated = $request->validate([
            'task_id' => ['required', 'integer'],
        ]);

        $task = $this->findWorkspaceTask($scope->workspace(), (int) $validated['task_id']);

        if ($task instanceof Response) {
            return $task;
        }

        $this->loadTaskParentPath($task);

        return Response::structured([
            'task' => $this->formatTask($task),
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'task_id' => $schema->integer()
                ->description('The ID of the task to retrieve.')
                ->required(),
        ];
    }
}
