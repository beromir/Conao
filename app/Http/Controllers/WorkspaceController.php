<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreWorkspaceRequest;
use App\Http\Requests\UpdateWorkspaceRequest;
use App\Models\Workspace;
use App\Support\WorkspaceContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class WorkspaceController extends Controller
{
    private const array GLOBAL_VIEW_ROUTES = [
        '/inbox' => 'inbox',
        '/today' => 'today',
        '/upcoming' => 'upcoming',
        '/closed-tasks' => 'closedTasks',
        '/archive' => 'archive',
    ];

    public function __construct(
        private WorkspaceContext $workspaceContext,
    ) {}

    public function store(StoreWorkspaceRequest $request): Response
    {
        $workspace = $request->user()->workspaces()->create([
            'title' => $request->validated('title'),
        ]);

        $this->workspaceContext->set($request, $workspace);
        Inertia::clearHistory();

        return to_route('inbox');
    }

    public function update(UpdateWorkspaceRequest $request, Workspace $workspace): Response
    {
        Gate::authorize('update', $workspace);

        $workspace->title = $request->validated('title');
        $workspace->save();

        return back();
    }

    public function destroy(Request $request, Workspace $workspace): Response
    {
        Gate::authorize('delete', $workspace);

        $wasCurrent = $this->workspaceContext->resolve($request)?->id === $workspace->id;

        DB::transaction(function () use ($request, $workspace): void {
            $remainingCount = $request->user()
                ->workspaces()
                ->lockForUpdate()
                ->count();

            abort_if($remainingCount <= 1, 403);

            $workspace->delete();
        });

        if ($wasCurrent) {
            $this->workspaceContext->forget($request);
        }

        Inertia::clearHistory();

        return to_route($this->redirectRouteFor($request));
    }

    public function switch(Request $request, Workspace $workspace): Response
    {
        Gate::authorize('switch', $workspace);

        $this->workspaceContext->set($request, $workspace);
        Inertia::clearHistory();

        return to_route($this->redirectRouteFor($request));
    }

    private function redirectRouteFor(Request $request): string
    {
        $refererPath = parse_url((string) $request->headers->get('referer', ''), PHP_URL_PATH);

        return self::GLOBAL_VIEW_ROUTES[$refererPath] ?? 'inbox';
    }
}
