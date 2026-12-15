<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\InteractsWithWorkspaceScope;
use App\Models\Task;
use App\Models\TaskList;
use App\Models\TaskListGroup;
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

#[Name('delete_task_list')]
#[Description('Delete a task list inside the authorized Conao workspace. Tasks in the list and its groups are kept and moved to Inbox, child lists become top-level, and the list\'s groups are removed.')]
#[IsDestructive]
class DeleteTaskListTool extends Tool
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
        ]);

        $workspace = $scope->workspace();
        $list = $this->findWorkspaceTaskList($workspace, (int) $validated['task_list_id']);

        if ($list instanceof Response) {
            return $list;
        }

        $listId = $list->id;

        [$movedTasksCount, $deletedGroupsCount] = DB::transaction(function () use ($workspace, $list): array {
            $groupIds = $list->taskListGroups()->pluck('id');
            $movedTasksCount = 0;

            /** @var Task $task */
            foreach ($list->tasks()->get() as $task) {
                $task->parentList()->dissociate();
                $task->save();
                $movedTasksCount++;
            }

            if ($groupIds->isNotEmpty()) {
                $groupedTasks = Task::forWorkspace($workspace)
                    ->where('parent_list_type', TaskListGroup::class)
                    ->whereIn('parent_list_id', $groupIds)
                    ->get();

                /** @var Task $task */
                foreach ($groupedTasks as $task) {
                    $task->parentList()->dissociate();
                    $task->save();
                    $movedTasksCount++;
                }

                $list->taskListGroups()->delete();
            }

            TaskList::forWorkspace($workspace)
                ->where('parent_task_list_id', $list->id)
                ->update(['parent_task_list_id' => null]);

            $list->unarchive();
            $list->delete();

            return [$movedTasksCount, $groupIds->count()];
        });

        return Response::structured([
            'deleted' => true,
            'task_list_id' => $listId,
            'moved_tasks_count' => $movedTasksCount,
            'deleted_groups_count' => $deletedGroupsCount,
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'task_list_id' => $schema->integer()
                ->description('The ID of the task list to delete.')
                ->required(),
        ];
    }
}
