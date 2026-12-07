<?php

namespace App\Modules\Projects\Policies;

use App\Models\User;
use App\Modules\Projects\Models\Project;
use App\Shared\Enums\UserRole;

class ProjectPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Project $project): bool
    {
        if ($user->hasAnyRole([UserRole::SuperAdmin->value, UserRole::OperationsManager->value, UserRole::AdminSales->value, UserRole::Finance->value])) {
            return true;
        }

        if ($user->isCustomer()) {
            return $project->agreement?->customer_id === $user->id;
        }

        if ($user->hasRole(UserRole::ProjectStaff->value)) {
            return $project->manager_id === $user->id
                || $project->members()->where('user_id', $user->id)->exists()
                || $project->tasks()->where('assigned_user_id', $user->id)->exists();
        }

        if ($user->isVendor()) {
            $vendorId = $user->vendorProfile?->id;

            return $vendorId !== null && $project->tasks()->where('assigned_vendor_id', $vendorId)->exists();
        }

        return false;
    }

    public function manage(User $user, Project $project): bool
    {
        if ($user->hasAnyRole([UserRole::SuperAdmin->value, UserRole::OperationsManager->value])) {
            return true;
        }

        return $project->manager_id === $user->id;
    }
}
