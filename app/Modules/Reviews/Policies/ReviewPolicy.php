<?php

namespace App\Modules\Reviews\Policies;

use App\Models\User;
use App\Modules\Projects\Models\Project;
use App\Shared\Enums\UserRole;

class ReviewPolicy
{
    public function submit(User $user, Project $project): bool
    {
        return $user->isCustomer() && $project->agreement?->customer_id === $user->id;
    }

    public function evaluate(User $user, Project $project): bool
    {
        return $user->hasAnyRole([
            UserRole::SuperAdmin->value,
            UserRole::OperationsManager->value,
            UserRole::AdminSales->value,
        ]);
    }
}
