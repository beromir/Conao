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
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[Name('change_task_state')]
#[Description('Change a task state to open, closed, or canceled inside the authorized Conao workspace.')]
#[IsIdempotent]
class ChangeTaskStateTool extends Tool
{
    use InteractsWithWorkspaceScope;

    public function shouldRegister(): bool
    {
        return $this->resolveWritePermission();
    }

    public function handle(Request $request): Response|ResponseFactory
    {
        $scope = $this->resolveScope($request);

        if (! $scope || ! $scope->canWrite()) {
            return Response::error('This connection does not have write access.');
        }

        $validated = $request->validate([
            'task_id' => ['required', 'integer'],
            'state' => ['required', 'string', 'in:open,closed,canceled'],
        ]);

        $task = $this->findWorkspaceTask($scope->workspace(), (int) $validated['task_id']);

        if ($task instanceof Response) {
            return $task;
        }

        $task->state = $validated['state'];
        $task->save();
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
                ->description('The ID of the task.')
                ->required(),
            'state' => $schema->string()
                ->enum(['open', 'closed', 'canceled'])
                ->description('Target state for the task.')
                ->required(),
        ];
    }
}
