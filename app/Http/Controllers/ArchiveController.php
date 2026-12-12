<?php

namespace App\Http\Controllers;

use App\Http\Requests\ArchiveRequest;
use App\Models\TaskList;
use App\Support\WorkspaceContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class ArchiveController extends Controller
{
    public function __construct(
        private WorkspaceContext $workspaceContext,
    ) {}

    public function index(Request $request)
    {
        $workspace = $this->workspaceContext->resolve($request);

        return Inertia::render('archive/Index', [
            'archivedTaskLists' => TaskList::forWorkspace($workspace)
                ->orderBy('title')
                ->archived()
                ->get()
                ->transform(fn (TaskList $taskList) => $taskList->getData()),
        ]);
    }

    public function archive(ArchiveRequest $request)
    {
        $taskList = TaskList::findOrFail($request->validated('taskListId'));

        Gate::authorize('archive', $taskList);

        $taskList->markAsArchived();

        return back();
    }

    public function unarchive(ArchiveRequest $request)
    {
        $taskList = TaskList::findOrFail($request->validated('taskListId'));

        Gate::authorize('archive', $taskList);

        $taskList->unarchive();

        return back();
    }
}
