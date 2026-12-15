<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\InteractsWithWorkspaceScope;
use App\Models\Task;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Support\Facades\DB;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Name('delete_task_list_group')]
#[Description('Delete a task list group inside the authorized Conao workspace. Tasks in the group are kept and moved up to its parent task list.')]
#[IsDestructive]
class DeleteTaskListGroupTool extends Tool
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
        ]);

        $workspace = $scope->workspace();
        $group = $this->findWorkspaceTaskListGroup($workspace, (int) $validated['task_list_group_id']);

        if ($group instanceof Response) {
            return $group;
        }

        $groupId = $group->id;
        $taskList = $group->taskList;

        $movedTasksCount = DB::transaction(function () use ($group, $taskList): int {
            $tasks = $group->tasks()->get();

            /** @var Task $task */
            foreach ($tasks as $task) {
                if ($taskList) {
                    $task->parentList()->associate($taskList);
                } else {
                    $task->parentList()->dissociate();
                }

                $task->save();
            }

            $group->delete();

            return $tasks->count();
        });

        return Response::structured([
            'deleted' => true,
            'task_list_group_id' => $groupId,
            'task_list_id' => $taskList?->id,
            'moved_tasks_count' => $movedTasksCount,
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'task_list_group_id' => $schema->integer()
                ->description('The ID of the task list group to delete.')
                ->required(),
        ];
    }
}
