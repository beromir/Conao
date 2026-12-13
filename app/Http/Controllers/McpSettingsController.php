<?php

namespace App\Http\Controllers;

use App\Models\McpOAuthGrant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class McpSettingsController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $grants = $user->mcpOAuthGrants()
            ->with(['workspace', 'client'])
            ->latest('updated_at')
            ->get();

        $connections = $grants
            ->filter(fn (McpOAuthGrant $grant): bool => $grant->workspace !== null && $grant->client !== null)
            ->map(fn (McpOAuthGrant $grant): array => [
                'clientId' => $grant->client_id,
                'clientName' => $grant->client->name,
                'workspaceId' => $grant->workspace_id,
                'workspaceTitle' => $grant->workspace->title,
                'canWrite' => $grant->can_write,
                'authorizedAt' => $grant->updated_at?->toIso8601String(),
            ])
            ->values();

        return Inertia::render('settings/Mcp', [
            'mcpUrl' => url('/mcp'),
            'connections' => $connections,
        ]);
    }

    public function destroy(Request $request, string $clientId): RedirectResponse
    {
        $user = $request->user();

        DB::transaction(function () use ($user, $clientId): void {
            McpOAuthGrant::revokeTokensForClients($user->id, [$clientId]);

            McpOAuthGrant::query()
                ->where('user_id', $user->id)
                ->where('client_id', $clientId)
                ->delete();
        });

        return back();
    }
}
