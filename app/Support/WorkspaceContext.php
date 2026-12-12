<?php

namespace App\Support;

use App\Models\User;
use App\Models\Workspace;
use Illuminate\Http\Request;

class WorkspaceContext
{
    public const string SESSION_KEY = 'current_workspace_id';

    private ?Workspace $current = null;

    public function resolve(Request $request): ?Workspace
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return null;
        }

        if ($this->current && $this->current->user_id === $user->id) {
            return $this->current;
        }

        $workspaceId = $request->session()->get(self::SESSION_KEY);

        $workspace = $workspaceId
            ? $user->workspaces()->find($workspaceId)
            : null;

        if (! $workspace) {
            $workspace = $user->workspaces()->oldest('id')->first()
                ?? $user->workspaces()->create(['title' => 'Personal']);
        }

        $this->set($request, $workspace);

        return $workspace;
    }

    public function set(Request $request, Workspace $workspace): void
    {
        $this->current = $workspace;
        $request->session()->put(self::SESSION_KEY, $workspace->id);
    }

    public function forget(Request $request): void
    {
        $this->current = null;
        $request->session()->forget(self::SESSION_KEY);
    }
}
