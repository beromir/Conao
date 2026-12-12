<?php

namespace App\Policies;

use App\Models\TaskListGroup;
use App\Models\User;

class TaskListGroupPolicy
{
    public function update(User $user, TaskListGroup $taskListGroup): bool
    {
        return $taskListGroup->user_id === $user->id;
    }

    public function delete(User $user, TaskListGroup $taskListGroup): bool
    {
        return $taskListGroup->user_id === $user->id;
    }
}
