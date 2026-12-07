<?php

namespace App\Modules\Vendors\Policies;

use App\Models\User;
use App\Modules\Vendors\Models\Vendor;
use App\Shared\Enums\UserRole;

class VendorPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([
            UserRole::SuperAdmin->value,
            UserRole::OperationsManager->value,
            UserRole::AdminSales->value,
            UserRole::Finance->value,
            UserRole::ProjectStaff->value,
            UserRole::Vendor->value,
        ]);
    }

    public function view(User $user, Vendor $vendor): bool
    {
        if ($user->hasAnyRole([UserRole::SuperAdmin->value, UserRole::OperationsManager->value, UserRole::AdminSales->value, UserRole::Finance->value, UserRole::ProjectStaff->value])) {
            return true;
        }

        return $user->isVendor() && $vendor->user_id === $user->id;
    }

    public function manage(User $user): bool
    {
        return $user->hasAnyRole([UserRole::SuperAdmin->value, UserRole::OperationsManager->value]);
    }
}
