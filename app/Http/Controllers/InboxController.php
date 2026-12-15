<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Support\WorkspaceContext;
use Illuminate\Http\Request;
use Inertia\Inertia;

class InboxController extends Controller
{
    public function __construct(
        private WorkspaceContext $workspaceContext,
    ) {}

    public function index(Request $request)
    {
        $workspace = $this->workspaceContext->resolve($request);

        return Inertia::render('inbox/Index', [
            'tasks' => Task::forWorkspace($workspace)
                ->orderBy('created_at', 'desc')
                ->whereNull('parent_list_id')
                ->whereNull('parent_list_type')
                ->get()
                ->transform(fn (Task $task) => $task->getData([
                    'listTitle' => null,
                    'groupTitle' => null,
                    'taskListId' => null,
                ])),
        ]);
    }
}
