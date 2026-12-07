<?php

namespace App\Modules\Quotations\Policies;

use App\Models\User;
use App\Modules\Quotations\Models\Quotation;
use App\Shared\Enums\QuotationStatus;
use App\Shared\Enums\UserRole;

class QuotationPolicy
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

    public function view(User $user, Quotation $quotation): bool
    {
        if ($user->hasAnyRole([UserRole::SuperAdmin->value, UserRole::AdminSales->value, UserRole::OperationsManager->value, UserRole::Finance->value])) {
            return true;
        }

        if ($user->isCustomer()) {
            return $quotation->order?->customer_id === $user->id && $quotation->status !== QuotationStatus::Draft;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole([UserRole::SuperAdmin->value, UserRole::AdminSales->value]);
    }

    public function send(User $user, Quotation $quotation): bool
    {
        return $user->hasAnyRole([UserRole::SuperAdmin->value, UserRole::AdminSales->value]);
    }

    public function approve(User $user, Quotation $quotation): bool
    {
        return $user->hasAnyRole([UserRole::SuperAdmin->value, UserRole::OperationsManager->value]);
    }

    public function respond(User $user, Quotation $quotation): bool
    {
        return $user->isCustomer() && $quotation->order?->customer_id === $user->id;
    }

    public function comment(User $user, Quotation $quotation): bool
    {
        return $this->view($user, $quotation);
    }
}
