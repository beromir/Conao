<?php

use App\Models\McpOAuthGrant;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Passport\AuthCode;
use Laravel\Passport\Passport;
use Laravel\Passport\RefreshToken;
use Laravel\Passport\Token;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->tempKeysPath = sys_get_temp_dir().'/conao-test-passport-keys-'.Str::random(8);
    File::ensureDirectoryExists($this->tempKeysPath);
    config()->set('conao.mcp.keys_path', $this->tempKeysPath);
    Passport::loadKeysFrom($this->tempKeysPath);
    Artisan::call('passport:keys', ['--force' => true]);
});

afterEach(function () {
    if (isset($this->tempKeysPath) && File::isDirectory($this->tempKeysPath)) {
        File::deleteDirectory($this->tempKeysPath);
    }
});

function mcpJsonRpc(string $method, array $params = [], int $id = 1): array
{
    return [
        'jsonrpc' => '2.0',
        'id' => $id,
        'method' => $method,
        'params' => $params,
    ];
}

test('all MCP, OAuth, and MCP settings endpoints return 404 when MCP is disabled', function () {
    config()->set('conao.mcp.enabled', false);

    $user = User::factory()->create();
    Workspace::factory()->for($user)->create(['title' => 'Personal']);

    $this->postJson('/mcp', mcpJsonRpc('initialize'))->assertNotFound();
    $this->get('/.well-known/oauth-protected-resource')->assertNotFound();
    $this->get('/.well-known/oauth-authorization-server')->assertNotFound();
    $this->postJson('/oauth/register', ['redirect_uris' => ['http://localhost/cb']])->assertNotFound();
    $this->get('/oauth/authorize')->assertNotFound();
    $this->post('/oauth/token')->assertNotFound();

    $this->actingAs($user)->get(route('settings.mcp'))->assertNotFound();
    $this->actingAs($user)->delete(route('settings.mcp.destroy', 'client-1'))->assertNotFound();

    $this->actingAs($user)
        ->get(route('inbox'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('mcpEnabled', false));
});

test('full OAuth 2.1 PKCE flow attaches workspace scope, propagates on token refresh, and revokes cleanly from settings', function () {
    config()->set('conao.mcp.enabled', true);

    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $personal = Workspace::factory()->for($user)->create(['title' => 'Personal']);
    $work = Workspace::factory()->for($user)->create(['title' => 'Work']);
    $otherWorkspace = Workspace::factory()->for($otherUser)->create(['title' => 'Other']);

    createTaskFor($personal, 'Personal task');
    createTaskFor($work, 'Work task');

    // Discovery metadata is available, device flow stays disabled, and unauthenticated /mcp returns 401
    $this->get('/.well-known/oauth-protected-resource')
        ->assertOk()
        ->assertJsonPath('scopes_supported.0', 'mcp:use');

    $this->get('/oauth/device')->assertNotFound();

    $this->postJson('/mcp', mcpJsonRpc('initialize'))
        ->assertUnauthorized()
        ->assertHeader('WWW-Authenticate');

    // Dynamic Client Registration
    $register = $this->postJson('/oauth/register', [
        'client_name' => 'Claude Code',
        'redirect_uris' => ['http://localhost:8765/callback'],
    ])->assertCreated();

    $clientId = $register->json('client_id');

    // PKCE challenge
    $codeVerifier = Str::random(64);
    $codeChallenge = rtrim(strtr(base64_encode(hash('sha256', $codeVerifier, true)), '+/', '-_'), '=');

    // Consent screen renders Svelte Authorize page with user's workspaces
    $this->actingAs($user)
        ->get('/oauth/authorize?'.http_build_query([
            'client_id' => $clientId,
            'redirect_uri' => 'http://localhost:8765/callback',
            'response_type' => 'code',
            'scope' => 'mcp:use',
            'state' => 'xyz123',
            'code_challenge' => $codeChallenge,
            'code_challenge_method' => 'S256',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('mcp/Authorize')
            ->where('client.name', 'Claude Code')
            ->where('userEmail', $user->email)
            ->has('workspaces', 2)
        );

    $authToken = session('authToken');
    expect($authToken)->not->toBeEmpty();

    // Approving another user's workspace is rejected
    $this->actingAs($user)
        ->post(route('mcp.oauth.approve'), [
            'auth_token' => $authToken,
            'workspace_id' => $otherWorkspace->id,
            'access_level' => 'read',
        ])
        ->assertSessionHasErrors('workspace_id');

    // Approve Work workspace as read-only
    $approveResponse = $this->actingAs($user)
        ->post(route('mcp.oauth.approve'), [
            'auth_token' => $authToken,
            'workspace_id' => $work->id,
            'access_level' => 'read',
        ])
        ->assertRedirect();

    $redirectUrl = $approveResponse->headers->get('Location');
    parse_str((string) parse_url((string) $redirectUrl, PHP_URL_QUERY), $query);
    expect($query['code'] ?? null)->not->toBeEmpty();

    // Exchange code for access + refresh token
    $tokenResponse = $this->postJson('/oauth/token', [
        'grant_type' => 'authorization_code',
        'client_id' => $clientId,
        'redirect_uri' => 'http://localhost:8765/callback',
        'code_verifier' => $codeVerifier,
        'code' => $query['code'],
    ])->assertOk();

    $accessToken = $tokenResponse->json('access_token');
    $refreshToken = $tokenResponse->json('refresh_token');

    expect($accessToken)->not->toBeEmpty()
        ->and($refreshToken)->not->toBeEmpty()
        ->and(McpOAuthGrant::where('user_id', $user->id)->where('client_id', $clientId)->where('workspace_id', $work->id)->where('can_write', false)->exists())->toBeTrue();

    // Call /mcp with the OAuth access token: sees only Work tasks and only read tools
    $toolsList = $this->withToken($accessToken)
        ->postJson('/mcp', mcpJsonRpc('tools/list'))
        ->assertOk();

    $listedNames = collect($toolsList->json('result.tools'))->pluck('name')->all();
    expect($listedNames)->toBe(['get_workspace', 'list_task_lists', 'list_tasks', 'get_task']);

    $listTasks = $this->withToken($accessToken)
        ->postJson('/mcp', mcpJsonRpc('tools/call', ['name' => 'list_tasks', 'arguments' => []]))
        ->assertOk();

    $contentText = $listTasks->json('result.content.0.text');
    expect($contentText)->toContain('Work task')
        ->and($contentText)->not->toContain('Personal task');

    // Refresh token issues a new access token that automatically resolves the same workspace grant
    $refreshResponse = $this->postJson('/oauth/token', [
        'grant_type' => 'refresh_token',
        'client_id' => $clientId,
        'refresh_token' => $refreshToken,
        'scope' => 'mcp:use',
    ])->assertOk();

    $refreshedAccessToken = $refreshResponse->json('access_token');
    expect($refreshedAccessToken)->not->toBeEmpty();

    $this->withToken($refreshedAccessToken)
        ->postJson('/mcp', mcpJsonRpc('tools/call', ['name' => 'get_workspace', 'arguments' => []]))
        ->assertOk()
        ->assertSee('Work');

    // Settings page shows the connection and revokes all access + refresh tokens
    $this->actingAs($user)
        ->get(route('settings.mcp'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('mcpEnabled', true)
            ->has('connections', 1)
            ->where('connections.0.clientName', 'Claude Code')
            ->where('connections.0.workspaceTitle', 'Work')
            ->where('connections.0.canWrite', false)
        );

    $this->actingAs($user)
        ->delete(route('settings.mcp.destroy', $clientId))
        ->assertRedirect();

    expect(McpOAuthGrant::where('user_id', $user->id)->where('client_id', $clientId)->exists())->toBeFalse()
        ->and(Token::where('user_id', $user->id)->where('client_id', $clientId)->where('revoked', false)->exists())->toBeFalse()
        ->and(RefreshToken::where('revoked', false)->exists())->toBeFalse();
});

test('deleting a workspace immediately revokes Passport tokens scoped to it', function () {
    config()->set('conao.mcp.enabled', true);

    $user = User::factory()->create();
    Workspace::factory()->for($user)->create(['title' => 'Personal']);
    $work = Workspace::factory()->for($user)->create(['title' => 'Work']);

    $register = $this->postJson('/oauth/register', [
        'client_name' => 'Cursor',
        'redirect_uris' => ['http://localhost:8765/callback'],
    ])->assertCreated();

    $clientId = $register->json('client_id');

    AuthCode::create([
        'id' => 'code-work-1',
        'user_id' => $user->id,
        'client_id' => $clientId,
        'scopes' => '["mcp:use"]',
        'revoked' => false,
        'expires_at' => now()->addMinutes(10),
    ]);

    Token::create([
        'id' => 'tok-work-1',
        'user_id' => $user->id,
        'client_id' => $clientId,
        'scopes' => ['mcp:use'],
        'revoked' => false,
        'expires_at' => now()->addDay(),
    ]);

    RefreshToken::create([
        'id' => 'ref-work-1',
        'access_token_id' => 'tok-work-1',
        'revoked' => false,
        'expires_at' => now()->addMonth(),
    ]);

    McpOAuthGrant::create([
        'user_id' => $user->id,
        'client_id' => $clientId,
        'workspace_id' => $work->id,
        'can_write' => true,
    ]);

    $work->delete();

    expect(AuthCode::find('code-work-1')->revoked)->toBeTrue()
        ->and(Token::find('tok-work-1')->revoked)->toBeTrue()
        ->and(RefreshToken::find('ref-work-1')->revoked)->toBeTrue()
        ->and(McpOAuthGrant::where('client_id', $clientId)->exists())->toBeFalse();
});

test('oauth authorization omitting scope still mints mcp:use token and revoking invalidates pending auth codes', function () {
    config()->set('conao.mcp.enabled', true);

    $user = User::factory()->create();
    $personal = Workspace::factory()->for($user)->create(['title' => 'Personal']);

    $clientId = $this->postJson('/oauth/register', [
        'client_name' => 'No Scope Client',
        'redirect_uris' => ['http://localhost:8765/callback'],
    ])->assertCreated()->json('client_id');

    $codeVerifier = Str::random(64);
    $codeChallenge = rtrim(strtr(base64_encode(hash('sha256', $codeVerifier, true)), '+/', '-_'), '=');

    // Omit scope parameter completely on /oauth/authorize
    $this->actingAs($user)
        ->get('/oauth/authorize?'.http_build_query([
            'client_id' => $clientId,
            'redirect_uri' => 'http://localhost:8765/callback',
            'response_type' => 'code',
            'state' => 'noscope',
            'code_challenge' => $codeChallenge,
            'code_challenge_method' => 'S256',
        ]))
        ->assertOk();

    $approveResponse = $this->actingAs($user)
        ->post(route('mcp.oauth.approve'), [
            'auth_token' => session('authToken'),
            'workspace_id' => $personal->id,
            'access_level' => 'read',
        ])
        ->assertRedirect();

    parse_str((string) parse_url((string) $approveResponse->headers->get('Location'), PHP_URL_QUERY), $query);

    $accessToken = $this->postJson('/oauth/token', [
        'grant_type' => 'authorization_code',
        'client_id' => $clientId,
        'redirect_uri' => 'http://localhost:8765/callback',
        'code_verifier' => $codeVerifier,
        'code' => $query['code'],
    ])->assertOk()->json('access_token');

    $this->withToken($accessToken)
        ->postJson('/mcp', mcpJsonRpc('tools/call', ['name' => 'get_workspace', 'arguments' => []]))
        ->assertOk()
        ->assertSee('Personal');

    // Create a pending auth code and verify revoking the connection revokes it too
    AuthCode::create([
        'id' => 'pending-code-1',
        'user_id' => $user->id,
        'client_id' => $clientId,
        'scopes' => '["mcp:use"]',
        'revoked' => false,
        'expires_at' => now()->addMinutes(10),
    ]);

    $this->actingAs($user)
        ->delete(route('settings.mcp.destroy', $clientId))
        ->assertRedirect();

    expect(AuthCode::find('pending-code-1')->revoked)->toBeTrue();
});

test('dynamic client registration endpoint is rate limited', function () {
    config()->set('conao.mcp.enabled', true);

    for ($i = 0; $i < 10; $i++) {
        $this->postJson('/oauth/register', [
            'client_name' => "Client {$i}",
            'redirect_uris' => ['http://localhost:8765/callback'],
        ])->assertCreated();
    }

    $this->postJson('/oauth/register', [
        'client_name' => 'Flood Client',
        'redirect_uris' => ['http://localhost:8765/callback'],
    ])->assertTooManyRequests();
});
