<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\InteractsWithWorkspaceScope;
use App\Models\TaskListGroup;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;

#[Name('create_task_list_group')]
#[Description('Create a new group inside a task list in the authorized Conao workspace.')]
class CreateTaskListGroupTool extends Tool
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
            'title' => ['required', 'string', 'min:2', 'max:255'],
            'task_list_id' => ['required', 'integer'],
        ]);

        $workspace = $scope->workspace();
        $taskList = $this->findWorkspaceTaskList($workspace, (int) $validated['task_list_id']);

        if ($taskList instanceof Response) {
            return $taskList;
        }

        $group = new TaskListGroup;
        $group->title = $validated['title'];
        $group->user_id = $workspace->user_id;
        $group->workspace_id = $workspace->id;
        $group->task_list_id = $taskList->id;
        $group->save();

        $group->setRelation('taskList', $taskList);
        $group->open_tasks_count = 0;

        return Response::structured([
            'task_list_group' => $this->formatTaskListGroup($group),
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()
                ->description('Group title (at least 2 characters).')
                ->required(),
            'task_list_id' => $schema->integer()
                ->description('The ID of the task list to create the group in.')
                ->required(),
        ];
    }
}
