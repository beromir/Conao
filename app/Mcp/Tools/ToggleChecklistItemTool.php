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

#[Name('toggle_checklist_item')]
#[Description('Toggle or set the state (open or closed) of a checklist item on a task inside the authorized Conao workspace.')]
class ToggleChecklistItemTool extends Tool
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
            'item_id' => ['required', 'string'],
            'state' => ['nullable', 'string', 'in:open,closed'],
        ]);

        $task = $this->findWorkspaceTask($scope->workspace(), (int) $validated['task_id']);

        if ($task instanceof Response) {
            return $task;
        }

        $checklist = $task->checklist ?? [];
        $found = false;

        foreach ($checklist as $index => $item) {
            if (($item['id'] ?? null) === $validated['item_id']) {
                $currentState = $item['state'] ?? 'open';
                $checklist[$index]['state'] = $validated['state'] ?? ($currentState === 'open' ? 'closed' : 'open');
                $found = true;
                break;
            }
        }

        if (! $found) {
            return Response::error("Checklist item [{$validated['item_id']}] was not found on task [{$task->id}].");
        }

        $task->checklist = $checklist;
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
                ->description('The ID of the task containing the checklist item.')
                ->required(),
            'item_id' => $schema->string()
                ->description('The UUID of the checklist item.')
                ->required(),
            'state' => $schema->string()
                ->enum(['open', 'closed'])
                ->description('Optional explicit target state; omit to toggle between open and closed.'),
        ];
    }
}
