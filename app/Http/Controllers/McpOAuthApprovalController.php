<?php

namespace App\Http\Controllers;

use App\Models\McpOAuthGrant;
use App\Models\Workspace;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Laravel\Passport\Http\Controllers\ConvertsPsrResponses;
use Laravel\Passport\Http\Controllers\HandlesOAuthErrors;
use Laravel\Passport\Http\Controllers\RetrievesAuthRequestFromSession;
use League\OAuth2\Server\AuthorizationServer;
use Psr\Http\Message\ResponseInterface;
use Symfony\Component\HttpFoundation\Response;

class McpOAuthApprovalController extends Controller
{
    use ConvertsPsrResponses, HandlesOAuthErrors, RetrievesAuthRequestFromSession;

    public function __construct(
        protected AuthorizationServer $server,
    ) {}

    public function __invoke(Request $request, ResponseInterface $psrResponse): Response
    {
        $user = $request->user();

        $validated = $request->validate([
            'auth_token' => ['required', 'string'],
            'workspace_id' => [
                'required',
                'integer',
                Rule::exists(Workspace::class, 'id')->where('user_id', $user->id),
            ],
            'access_level' => ['required', 'string', Rule::in(['read', 'write'])],
        ]);

        // Pull the server-signed authorization request from session so client_id cannot be tampered with.
        $authRequest = $this->getAuthRequestFromSession($request);
        $clientId = $authRequest->getClient()->getIdentifier();
        $canWrite = $validated['access_level'] === 'write';
        $workspaceId = (int) $validated['workspace_id'];

        DB::transaction(function () use ($user, $clientId, $workspaceId, $canWrite): void {
            McpOAuthGrant::revokeTokensForClients($user->id, [$clientId]);

            McpOAuthGrant::query()->updateOrCreate(
                [
                    'user_id' => $user->id,
                    'client_id' => $clientId,
                ],
                [
                    'workspace_id' => $workspaceId,
                    'can_write' => $canWrite,
                ],
            );
        });

        $authRequest->setAuthorizationApproved(true);

        return $this->withErrorHandling(fn () => $this->convertResponse(
            $this->server->completeAuthorizationRequest($authRequest, $psrResponse)
        ), $authRequest->getGrantTypeId() === 'implicit');
    }
}
