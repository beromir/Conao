<?php

namespace App\Http\Middleware;

use App\Models\TaskList;
use App\Models\Workspace;
use App\Support\WorkspaceContext;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Middleware;
use Inertia\OnceProp;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    public function __construct(
        private WorkspaceContext $workspaceContext,
    ) {}

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public static function taskListsOnceProp(Workspace $workspace, bool $fresh = false): OnceProp
    {
        $prop = Inertia::once(fn () => TaskList::forWorkspace($workspace)
            ->orderBy('title')
            ->notArchived()
            ->withCount('openTasks')
            ->with(['taskListGroups' => function ($query) {
                $query->withCount('openTasks');
            }])
            ->get()
            ->transform(fn (TaskList $taskList) => $taskList->getData([
                'tasksCount' => $taskList->open_tasks_count + $taskList->taskListGroups->sum('open_tasks_count'),
            ])))->as("taskLists:{$workspace->id}");

        return $fresh ? $prop->fresh() : $prop;
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $shared = parent::share($request);
        $shared['appName'] = Inertia::once(fn () => config('app.name'));
        $shared['mcpEnabled'] = fn () => (bool) config('conao.mcp.enabled');
        $shared['flash'] = [
            'createdTaskId' => fn () => $request->session()->get('createdTaskId'),
        ];

        if ($request->user()) {
            $workspace = $this->workspaceContext->resolve($request);

            $shared['currentWorkspace'] = function () use ($request) {
                $current = $this->workspaceContext->resolve($request);

                if (! $current) {
                    return null;
                }

                $current->loadCount(['taskLists', 'tasks']);

                return $current->getData([
                    'taskListsCount' => $current->task_lists_count,
                    'tasksCount' => $current->tasks_count,
                ]);
            };

            $shared['workspaces'] = fn () => $request->user()
                ->workspaces()
                ->orderBy('title')
                ->withCount(['taskLists', 'tasks'])
                ->get()
                ->map(fn (Workspace $item) => $item->getData([
                    'taskListsCount' => $item->task_lists_count,
                    'tasksCount' => $item->tasks_count,
                ]));

            if ($workspace) {
                $shared['taskLists'] = self::taskListsOnceProp($workspace);
            }
        }

        return $shared;
    }
}
