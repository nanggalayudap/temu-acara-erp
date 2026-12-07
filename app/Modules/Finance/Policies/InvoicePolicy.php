<?php

namespace App\Modules\Finance\Policies;

use App\Models\User;
use App\Modules\Finance\Models\Invoice;
use App\Shared\Enums\UserRole;

class InvoicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([
            UserRole::SuperAdmin->value,
            UserRole::Finance->value,
            UserRole::AdminSales->value,
            UserRole::OperationsManager->value,
            UserRole::Customer->value,
        ]);
    }

    public function view(User $user, Invoice $invoice): bool
    {
        if ($user->hasAnyRole([UserRole::SuperAdmin->value, UserRole::Finance->value, UserRole::AdminSales->value, UserRole::OperationsManager->value])) {
            return true;
        }

        return $user->isCustomer() && $invoice->customer_id === $user->id;
    }

    public function manage(User $user): bool
    {
        return $user->hasAnyRole([UserRole::SuperAdmin->value, UserRole::Finance->value]);
    }

    public function recordPayment(User $user, Invoice $invoice): bool
    {
        if ($this->manage($user)) {
            return true;
        }

        return $user->isCustomer() && $invoice->customer_id === $user->id;
    }
}
