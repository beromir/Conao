<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\InteractsWithWorkspaceScope;
use App\Models\Task;
use App\Models\TaskList;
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

#[Name('merge_task_lists')]
#[Description('Merge a source task list into a target task list inside the authorized Conao workspace. Moves direct tasks and groups (with their tasks) to the target list, promotes child lists to top-level, and deletes the source list.')]
#[IsDestructive]
class MergeTaskListsTool extends Tool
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
            'source_task_list_id' => ['required', 'integer'],
            'target_task_list_id' => ['required', 'integer'],
        ]);

        $workspace = $scope->workspace();
        $source = $this->findWorkspaceTaskList($workspace, (int) $validated['source_task_list_id']);

        if ($source instanceof Response) {
            return $source;
        }

        $target = $this->findWorkspaceTaskList($workspace, (int) $validated['target_task_list_id']);

        if ($target instanceof Response) {
            return $target;
        }

        if ($source->id === $target->id) {
            return Response::error('Source and target task lists must be different.');
        }

        $sourceId = $source->id;

        [$movedTasksCount, $movedGroupsCount] = DB::transaction(function () use ($workspace, $source, $target): array {
            $directTasks = $source->tasks()->get();

            /** @var Task $task */
            foreach ($directTasks as $task) {
                $task->parentList()->associate($target);
                $task->save();
            }

            $movedGroupsCount = $source->taskListGroups()->update([
                'task_list_id' => $target->id,
            ]);

            TaskList::forWorkspace($workspace)
                ->where('parent_task_list_id', $source->id)
                ->update(['parent_task_list_id' => null]);

            $source->unarchive();
            $source->delete();

            return [$directTasks->count(), $movedGroupsCount];
        });

        $target->refresh();
        $this->loadTaskListDetails($target);

        return Response::structured([
            'deleted_task_list_id' => $sourceId,
            'moved_tasks_count' => $movedTasksCount,
            'moved_groups_count' => $movedGroupsCount,
            'target_task_list' => $this->formatTaskList($target),
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'source_task_list_id' => $schema->integer()
                ->description('The ID of the task list to merge from (will be deleted).')
                ->required(),
            'target_task_list_id' => $schema->integer()
                ->description('The ID of the destination task list in this workspace.')
                ->required(),
        ];
    }
}
