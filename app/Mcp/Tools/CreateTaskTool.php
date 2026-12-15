<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\InteractsWithWorkspaceScope;
use App\Models\Task;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;

#[Name('create_task')]
#[Description('Create a new task in Inbox, a task list, or a task list group inside the authorized Conao workspace.')]
class CreateTaskTool extends Tool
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
            'planned_for' => ['nullable', 'date'],
            'deadline' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
            'checklist' => ['nullable', 'array'],
            'checklist.*.id' => ['nullable', 'string'],
            'checklist.*.title' => ['required', 'string'],
            'checklist.*.state' => ['nullable', 'string', 'in:open,closed'],
            'task_list_id' => ['nullable', 'integer'],
            'task_list_group_id' => ['nullable', 'integer'],
        ]);

        $workspace = $scope->workspace();
        $parent = $this->resolveParentContainer(
            $workspace,
            isset($validated['task_list_id']) ? (int) $validated['task_list_id'] : null,
            isset($validated['task_list_group_id']) ? (int) $validated['task_list_group_id'] : null,
        );

        if ($parent instanceof Response) {
            return $parent;
        }

        $task = new Task;
        $task->title = $validated['title'];
        $task->state = 'open';
        $task->user_id = $workspace->user_id;
        $task->workspace_id = $workspace->id;
        $task->planned_for = $this->normalizeDate($validated['planned_for'] ?? null);
        $task->deadline = $this->normalizeDate($validated['deadline'] ?? null);
        $task->notes = $validated['notes'] ?? null;
        $task->checklist = $this->normalizeChecklist($validated['checklist'] ?? null);

        if ($parent) {
            $task->parentList()->associate($parent);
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
            'title' => $schema->string()
                ->description('Task title (at least 2 characters).')
                ->required(),
            'planned_for' => $schema->string()
                ->description('Optional planned date (YYYY-MM-DD).'),
            'deadline' => $schema->string()
                ->description('Optional deadline date (YYYY-MM-DD).'),
            'notes' => $schema->string()
                ->description('Optional notes or context for the task.'),
            'checklist' => $schema->array()
                ->items($schema->object([
                    'title' => $schema->string()->required(),
                    'state' => $schema->string()->enum(['open', 'closed']),
                ]))
                ->description('Optional checklist items for the task.'),
            'task_list_id' => $schema->integer()
                ->description('Optional task list ID. Omit both task_list_id and task_list_group_id to place in Inbox.'),
            'task_list_group_id' => $schema->integer()
                ->description('Optional task list group ID inside this workspace.'),
        ];
    }
}
