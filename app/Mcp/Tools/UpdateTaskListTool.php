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

#[Name('update_task_list')]
#[Description('Update a task list (rename it or change its parent task list) inside the authorized Conao workspace. Only provided fields are modified.')]
#[IsIdempotent]
class UpdateTaskListTool extends Tool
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
            'title' => ['sometimes', 'required', 'string', 'min:2', 'max:255'],
            'parent_task_list_id' => ['sometimes', 'nullable', 'integer'],
        ]);

        $workspace = $scope->workspace();
        $list = $this->findWorkspaceTaskList($workspace, (int) $validated['task_list_id']);

        if ($list instanceof Response) {
            return $list;
        }

        if (array_key_exists('parent_task_list_id', $validated)) {
            $parentId = $validated['parent_task_list_id'];

            if ($parentId !== null) {
                $parentList = $this->findWorkspaceTaskList($workspace, (int) $parentId);

                if ($parentList instanceof Response) {
                    return $parentList;
                }

                if ($this->taskListCreatesCycle($workspace, $list, $parentList)) {
                    return Response::error('Cannot set parent_task_list_id because it would create a circular hierarchy.');
                }

                $list->parent_task_list_id = $parentList->id;
            } else {
                $list->parent_task_list_id = null;
            }
        }

        if (array_key_exists('title', $validated)) {
            $list->title = $validated['title'];
        }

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
            'task_list_id' => $schema->integer()
                ->description('The ID of the task list to update.')
                ->required(),
            'title' => $schema->string()
                ->description('Updated task list title (at least 2 characters).'),
            'parent_task_list_id' => $schema->integer()
                ->nullable()
                ->description('Parent task list ID to nest under, or null to make top-level.'),
        ];
    }
}
