<?php

namespace App\Providers;

use App\Support\McpScope;
use App\Support\WorkspaceContext;
use Illuminate\Support\ServiceProvider;
use Inertia\Inertia;
use Laravel\Mcp\Server\Registrar;
use Laravel\Passport\Passport;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(WorkspaceContext::class);
        $this->app->scoped(McpScope::class);

        Passport::$deviceCodeGrantEnabled = false;
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Passport::loadKeysFrom((string) config('conao.mcp.keys_path'));
        Passport::tokensCan([Registrar::OAUTH_SCOPE => 'Use MCP server']);
        Passport::defaultScopes([Registrar::OAUTH_SCOPE]);
        Passport::tokensExpireIn(now()->addDays(15));
        Passport::refreshTokensExpireIn(now()->addDays(60));

        Passport::authorizationView(function (array $parameters) {
            $user = $parameters['user'];
            $request = $parameters['request'];
            $client = $parameters['client'];

            return Inertia::render('mcp/Authorize', [
                'client' => [
                    'id' => $client->id,
                    'name' => $client->name,
                    'redirectUri' => $request->query('redirect_uri', $client->redirect_uris[0] ?? null),
                ],
                'userEmail' => $user->email,
                'state' => (string) $request->query('state', ''),
                'authToken' => $parameters['authToken'],
                'csrfToken' => $request->session()->token(),
                'approveUrl' => route('mcp.oauth.approve'),
                'denyUrl' => route('passport.authorizations.deny'),
                'workspaces' => $user->workspaces()->orderBy('title')->get()->map->getData(),
                'defaultWorkspaceId' => app(WorkspaceContext::class)->resolve($request)?->id,
            ]);
        });
    }
}
