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

#[Name('update_task')]
#[Description('Update fields on an existing task (title, planned_for, deadline, notes, checklist) inside the authorized Conao workspace. Only provided fields are modified.')]
class UpdateTaskTool extends Tool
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
            'title' => ['sometimes', 'required', 'string', 'min:2', 'max:255'],
            'planned_for' => ['sometimes', 'nullable', 'date'],
            'deadline' => ['sometimes', 'nullable', 'date'],
            'notes' => ['sometimes', 'nullable', 'string'],
            'checklist' => ['sometimes', 'nullable', 'array'],
            'checklist.*.id' => ['nullable', 'string'],
            'checklist.*.title' => ['required', 'string'],
            'checklist.*.state' => ['nullable', 'string', 'in:open,closed'],
        ]);

        $task = $this->findWorkspaceTask($scope->workspace(), (int) $validated['task_id']);

        if ($task instanceof Response) {
            return $task;
        }

        if (array_key_exists('title', $validated)) {
            $task->title = $validated['title'];
        }

        if (array_key_exists('planned_for', $validated)) {
            $task->planned_for = $this->normalizeDate($validated['planned_for']);
        }

        if (array_key_exists('deadline', $validated)) {
            $task->deadline = $this->normalizeDate($validated['deadline']);
        }

        if (array_key_exists('notes', $validated)) {
            $task->notes = $validated['notes'];
        }

        if (array_key_exists('checklist', $validated)) {
            $task->checklist = $this->normalizeChecklist($validated['checklist']);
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
                ->description('The ID of the task to update.')
                ->required(),
            'title' => $schema->string()
                ->description('Updated task title.'),
            'planned_for' => $schema->string()
                ->nullable()
                ->description('Planned date (YYYY-MM-DD) or null to clear.'),
            'deadline' => $schema->string()
                ->nullable()
                ->description('Deadline date (YYYY-MM-DD) or null to clear.'),
            'notes' => $schema->string()
                ->nullable()
                ->description('Updated notes or null to clear.'),
            'checklist' => $schema->array()
                ->items($schema->object([
                    'id' => $schema->string(),
                    'title' => $schema->string()->required(),
                    'state' => $schema->string()->enum(['open', 'closed']),
                ]))
                ->nullable()
                ->description('Replaces the checklist array, or pass null/empty array to clear.'),
        ];
    }
}
