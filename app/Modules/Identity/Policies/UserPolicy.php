<?php

namespace App\Modules\Identity\Policies;

use App\Models\User;
use App\Shared\Enums\UserRole;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(UserRole::SuperAdmin->value) || $user->can('users.manage');
    }

    public function manage(User $user): bool
    {
        return $user->hasRole(UserRole::SuperAdmin->value) || $user->can('users.manage');
    }
}
