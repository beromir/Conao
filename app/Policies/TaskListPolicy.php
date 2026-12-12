<?php

namespace App\Policies;

use App\Models\TaskList;
use App\Models\User;

class TaskListPolicy
{
    public function view(User $user, TaskList $taskList): bool
    {
        return $taskList->user_id === $user->id;
    }

    public function update(User $user, TaskList $taskList): bool
    {
        return $taskList->user_id === $user->id;
    }

    public function delete(User $user, TaskList $taskList): bool
    {
        return $taskList->user_id === $user->id;
    }

    public function archive(User $user, TaskList $taskList): bool
    {
        return $taskList->user_id === $user->id;
    }
}
