<?php

namespace App\Support;

use App\Models\McpOAuthGrant;
use App\Models\User;
use App\Models\Workspace;
use Laravel\Passport\AccessToken;
use Laravel\Passport\Token;
use RuntimeException;

class McpScope
{
    private ?Workspace $workspace = null;

    private bool $canWrite = false;

    public function set(Workspace $workspace, bool $canWrite): void
    {
        $this->workspace = $workspace;
        $this->canWrite = $canWrite;
    }

    public function resolveForUser(User $user): ?self
    {
        if ($this->workspace !== null && $this->workspace->user_id === $user->id) {
            return $this;
        }

        $token = $user->currentAccessToken();

        $clientId = match (true) {
            $token instanceof AccessToken => $token->oauth_client_id ?? null,
            $token instanceof Token => $token->client_id,
            default => null,
        };

        if (! is_string($clientId) || $clientId === '') {
            return null;
        }

        $grant = McpOAuthGrant::query()
            ->with('workspace')
            ->where('user_id', $user->id)
            ->where('client_id', $clientId)
            ->first();

        if (! $grant || ! $grant->workspace || $grant->workspace->user_id !== $user->id) {
            return null;
        }

        $this->set($grant->workspace, $grant->can_write);

        return $this;
    }

    public function isResolved(): bool
    {
        return $this->workspace !== null;
    }

    public function workspace(): Workspace
    {
        if (! $this->workspace) {
            throw new RuntimeException('MCP workspace scope has not been resolved.');
        }

        return $this->workspace;
    }

    public function canWrite(): bool
    {
        return $this->workspace !== null && $this->canWrite;
    }
}
