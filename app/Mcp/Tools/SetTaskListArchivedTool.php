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

#[Name('set_task_list_archived')]
#[Description('Archive or unarchive a task list inside the authorized Conao workspace.')]
#[IsIdempotent]
class SetTaskListArchivedTool extends Tool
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
            'task_list_id' => ['required', 'integer'],
            'archived' => ['required', 'boolean'],
        ]);

        $list = $this->findWorkspaceTaskList($scope->workspace(), (int) $validated['task_list_id']);

        if ($list instanceof Response) {
            return $list;
        }

        if ($validated['archived']) {
            $list->markAsArchived();
        } else {
            $list->unarchive();
        }

        $this->loadTaskListDetails($list);

        return Response::structured([
            'task_list' => $this->formatTaskList($list),
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'task_list_id' => $schema->integer()
                ->description('The ID of the task list to archive or unarchive.')
                ->required(),
            'archived' => $schema->boolean()
                ->description('True to archive the task list, false to unarchive it.')
                ->required(),
        ];
    }
}
