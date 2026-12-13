<?php

use App\Http\Middleware\EnsureMcpEnabled;
use App\Http\Middleware\EnsureMcpScope;
use App\Mcp\Servers\ConaoServer;
use Illuminate\Support\Facades\Route;
use Laravel\Mcp\Facades\Mcp;
use Laravel\Mcp\Server\Http\Controllers\OAuthRegisterController;

Route::middleware(EnsureMcpEnabled::class)->group(function (): void {
    Mcp::oauthRoutes(registration: false);

    Route::post('/oauth/register', OAuthRegisterController::class)
        ->middleware('throttle:10,1')
        ->name('mcp.oauth.register');

    Mcp::web('/mcp', ConaoServer::class)
        ->middleware(['auth:api', EnsureMcpScope::class]);
});
