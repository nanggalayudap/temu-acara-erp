<?php

namespace App\Modules\Tasks\Policies;

use App\Models\User;
use App\Modules\Tasks\Models\Task;
use App\Shared\Enums\UserRole;

class TaskPolicy
{
    public function view(User $user, Task $task): bool
    {
        if ($user->hasAnyRole([UserRole::SuperAdmin->value, UserRole::OperationsManager->value])) {
            return true;
        }

        if ($user->hasRole(UserRole::ProjectStaff->value)) {
            return $task->assigned_user_id === $user->id
                || $task->project->manager_id === $user->id
                || $task->project->members()->where('user_id', $user->id)->exists();
        }

        if ($user->isVendor()) {
            $vendorId = $user->vendorProfile?->id;

            return $vendorId !== null && $task->assigned_vendor_id === $vendorId;
        }

        return false;
    }

    public function manage(User $user, Task $task): bool
    {
        if ($user->hasAnyRole([UserRole::SuperAdmin->value, UserRole::OperationsManager->value])) {
            return true;
        }

        return $task->project->manager_id === $user->id;
    }

    public function updateProgress(User $user, Task $task): bool
    {
        if ($this->manage($user, $task)) {
            return true;
        }

        if ($user->hasRole(UserRole::ProjectStaff->value)) {
            return $task->assigned_user_id === $user->id;
        }

        if ($user->isVendor()) {
            $vendorId = $user->vendorProfile?->id;

            return $vendorId !== null && $task->assigned_vendor_id === $vendorId;
        }

        return false;
    }
}
