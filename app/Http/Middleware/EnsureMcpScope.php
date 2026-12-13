<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\McpScope;
use Closure;
use Illuminate\Http\Request;
use Laravel\Mcp\Server\Registrar;
use Symfony\Component\HttpFoundation\Response;

class EnsureMcpScope
{
    public function __construct(
        private McpScope $mcpScope,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user('api') ?? $request->user();

        if (! $user instanceof User) {
            abort(401);
        }

        if (! $user->tokenCan(Registrar::OAUTH_SCOPE)) {
            abort(403, 'Token is missing the required MCP scope.');
        }

        if (! $this->mcpScope->resolveForUser($user)) {
            abort(403, 'Token is not linked to an accessible workspace.');
        }

        return $next($request);
    }
}
