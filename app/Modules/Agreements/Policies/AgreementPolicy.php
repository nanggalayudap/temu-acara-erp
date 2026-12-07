<?php

namespace App\Modules\Agreements\Policies;

use App\Models\User;
use App\Modules\Agreements\Models\Agreement;
use App\Shared\Enums\UserRole;

class AgreementPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([
            UserRole::SuperAdmin->value,
            UserRole::AdminSales->value,
            UserRole::OperationsManager->value,
            UserRole::Finance->value,
            UserRole::Customer->value,
        ]);
    }

    public function view(User $user, Agreement $agreement): bool
    {
        if ($user->hasAnyRole([UserRole::SuperAdmin->value, UserRole::AdminSales->value, UserRole::OperationsManager->value, UserRole::Finance->value])) {
            return true;
        }

        return $user->isCustomer() && $agreement->customer_id === $user->id;
    }

    public function requestAmendment(User $user, Agreement $agreement): bool
    {
        if ($user->hasAnyRole([UserRole::SuperAdmin->value, UserRole::AdminSales->value, UserRole::OperationsManager->value])) {
            return true;
        }

        return $user->isCustomer() && $agreement->customer_id === $user->id;
    }

    public function approveAmendment(User $user, Agreement $agreement): bool
    {
        return $user->hasAnyRole([UserRole::SuperAdmin->value, UserRole::OperationsManager->value]);
    }
}
