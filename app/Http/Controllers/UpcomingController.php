<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Support\WorkspaceContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;

class UpcomingController extends Controller
{
    public function __construct(
        private WorkspaceContext $workspaceContext,
    ) {}

    public function index(Request $request)
    {
        $workspace = $this->workspaceContext->resolve($request);

        return Inertia::render('upcoming/Index', [
            'tasks' => Task::forWorkspace($workspace)
                ->oldest('planned_for')
                ->oldest('deadline')
                ->with('parentList')
                ->where(function (Builder $query) {
                    $query->whereDate('planned_for', '>', today())
                        ->orWhereDate('deadline', '>', today());
                })
                ->get()
                ->transform(fn (Task $task) => $task->getData(['parentListTitle' => $task->parentList?->title])),
        ]);
    }
}
