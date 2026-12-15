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

#[Name('move_task')]
#[Description('Move a task to Inbox, a task list, or a task list group inside the authorized Conao workspace.')]
#[IsIdempotent]
class MoveTaskTool extends Tool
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
            'task_list_id' => ['nullable', 'integer'],
            'task_list_group_id' => ['nullable', 'integer'],
        ]);

        $workspace = $scope->workspace();
        $task = $this->findWorkspaceTask($workspace, (int) $validated['task_id']);

        if ($task instanceof Response) {
            return $task;
        }

        $parent = $this->resolveParentContainer(
            $workspace,
            isset($validated['task_list_id']) ? (int) $validated['task_list_id'] : null,
            isset($validated['task_list_group_id']) ? (int) $validated['task_list_group_id'] : null,
        );

        if ($parent instanceof Response) {
            return $parent;
        }

        if ($parent) {
            $task->parentList()->associate($parent);
        } else {
            $task->parentList()->dissociate();
        }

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
                ->description('The ID of the task to move.')
                ->required(),
            'task_list_id' => $schema->integer()
                ->nullable()
                ->description('Destination task list ID. Omit or pass null for both list and group to move to Inbox.'),
            'task_list_group_id' => $schema->integer()
                ->nullable()
                ->description('Destination task list group ID.'),
        ];
    }
}
