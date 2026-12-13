<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Laravel\Passport\AuthCode;
use Laravel\Passport\Client;
use Laravel\Passport\RefreshToken;
use Laravel\Passport\Token;

class McpOAuthGrant extends Model
{
    protected $table = 'mcp_oauth_grants';

    protected $fillable = [
        'user_id',
        'client_id',
        'workspace_id',
        'can_write',
    ];

    protected function casts(): array
    {
        return [
            'can_write' => 'boolean',
        ];
    }

    /**
     * Revoke active auth codes, refresh tokens, and access tokens for the given user and client IDs.
     *
     * @param  array<int, string>  $clientIds
     */
    public static function revokeTokensForClients(int $userId, array $clientIds): void
    {
        if ($clientIds === []) {
            return;
        }

        AuthCode::query()
            ->where('user_id', $userId)
            ->whereIn('client_id', $clientIds)
            ->update(['revoked' => true]);

        $tokenIds = Token::query()
            ->where('user_id', $userId)
            ->whereIn('client_id', $clientIds)
            ->pluck('id');

        if ($tokenIds->isNotEmpty()) {
            RefreshToken::query()->whereIn('access_token_id', $tokenIds)->update(['revoked' => true]);
            Token::query()->whereIn('id', $tokenIds)->update(['revoked' => true]);
        }
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'client_id');
    }
}
