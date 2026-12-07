<?php

namespace App\Modules\Finance\Policies;

use App\Models\User;
use App\Modules\Finance\Models\Payment;
use App\Shared\Enums\UserRole;

class PaymentPolicy
{
    public function view(User $user, Payment $payment): bool
    {
        if ($user->hasAnyRole([UserRole::SuperAdmin->value, UserRole::Finance->value, UserRole::OperationsManager->value])) {
            return true;
        }

        return $user->isCustomer() && $payment->invoice?->customer_id === $user->id;
    }

    public function verify(User $user, Payment $payment): bool
    {
        return $user->hasAnyRole([UserRole::SuperAdmin->value, UserRole::Finance->value]);
    }
}
