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

#[Name('update_task_list_group')]
#[Description('Update a task list group (rename it or move it to another task list) inside the authorized Conao workspace. Only provided fields are modified.')]
#[IsIdempotent]
class UpdateTaskListGroupTool extends Tool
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
            'task_list_group_id' => ['required', 'integer'],
            'title' => ['sometimes', 'required', 'string', 'min:2', 'max:255'],
            'task_list_id' => ['sometimes', 'required', 'integer'],
        ]);

        $workspace = $scope->workspace();
        $group = $this->findWorkspaceTaskListGroup($workspace, (int) $validated['task_list_group_id']);

        if ($group instanceof Response) {
            return $group;
        }

        if (array_key_exists('task_list_id', $validated)) {
            $taskList = $this->findWorkspaceTaskList($workspace, (int) $validated['task_list_id']);

            if ($taskList instanceof Response) {
                return $taskList;
            }

            $group->task_list_id = $taskList->id;
        }

        if (array_key_exists('title', $validated)) {
            $group->title = $validated['title'];
        }

        $group->save();
        $group->load('taskList')->loadCount('openTasks');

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
            'task_list_group_id' => $schema->integer()
                ->description('The ID of the task list group to update.')
                ->required(),
            'title' => $schema->string()
                ->description('Updated group title (at least 2 characters).'),
            'task_list_id' => $schema->integer()
                ->description('Move the group (and its tasks) to another task list ID in this workspace.'),
        ];
    }
}
