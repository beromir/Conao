<?php

namespace App\Models;

use Database\Factories\WorkspaceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Workspace extends Model
{
    /** @use HasFactory<WorkspaceFactory> */
    use HasFactory;

    protected $fillable = [
        'title',
        'user_id',
    ];

    protected static function booted(): void
    {
        // Polymorphic archivables and Passport tokens have no DB foreign key cascade when a workspace is deleted.
        static::deleting(function (Workspace $workspace): void {
            Archive::query()
                ->where('archivable_type', TaskList::class)
                ->whereIn('archivable_id', $workspace->taskLists()->select('id'))
                ->delete();

            $clientIds = McpOAuthGrant::query()
                ->where('workspace_id', $workspace->id)
                ->pluck('client_id')
                ->all();

            McpOAuthGrant::revokeTokensForClients($workspace->user_id, $clientIds);
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function taskLists(): HasMany
    {
        return $this->hasMany(TaskList::class);
    }

    public function taskListGroups(): HasMany
    {
        return $this->hasMany(TaskListGroup::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    public function getData(array $additionalData = []): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            ...$additionalData,
        ];
    }
}
