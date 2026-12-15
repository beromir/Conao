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

#[Name('create_task_list')]
#[Description('Create a new task list (project), optionally nested under a parent task list, inside the authorized Conao workspace.')]
class CreateTaskListTool extends Tool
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
            'parent_task_list_id' => ['nullable', 'integer'],
        ]);

        $workspace = $scope->workspace();
        $parentTaskListId = null;

        if (isset($validated['parent_task_list_id'])) {
            $parentList = $this->findWorkspaceTaskList($workspace, (int) $validated['parent_task_list_id']);

            if ($parentList instanceof Response) {
                return $parentList;
            }

            $parentTaskListId = $parentList->id;
        }

        $list = new TaskList;
        $list->title = $validated['title'];
        $list->user_id = $workspace->user_id;
        $list->workspace_id = $workspace->id;
        $list->parent_task_list_id = $parentTaskListId;
        $list->save();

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
            'title' => $schema->string()
                ->description('Task list title (at least 2 characters).')
                ->required(),
            'parent_task_list_id' => $schema->integer()
                ->nullable()
                ->description('Optional parent task list ID to nest this list under.'),
        ];
    }
}
