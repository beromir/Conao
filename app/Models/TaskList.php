<?php

namespace App\Models;

use App\Models\Traits\Archivable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class TaskList extends Model
{
    use Archivable;

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    public function parentTaskList(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_task_list_id');
    }

    public function childTaskLists(): HasMany
    {
        return $this->hasMany(self::class, 'parent_task_list_id');
    }

    public function scopeForWorkspace(Builder $query, Workspace $workspace): Builder
    {
        return $query->where('workspace_id', $workspace->id);
    }

    public function tasks(): MorphMany
    {
        return $this->morphMany(Task::class, 'parent_list');
    }

    public function openTasks(): MorphMany
    {
        return $this->morphMany(Task::class, 'parent_list')->where('state', 'open');
    }

    public function taskListGroups(): HasMany
    {
        return $this->hasMany(TaskListGroup::class);
    }

    public function getData(array $additionalData = []): array
    {
        return [
            'id' => $this->id,
            'type' => $this::class,
            'title' => $this->title,
            'parentTaskListId' => $this->parent_task_list_id,
            'isArchived' => $this->isArchived(),
            ...$additionalData,
        ];
    }
}
