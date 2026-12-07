<?php

namespace App\Modules\Orders\Policies;

use App\Models\User;
use App\Modules\Orders\Models\Order;
use App\Shared\Enums\UserRole;

class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('orders.view') || $user->isCustomer();
    }

    public function view(User $user, Order $order): bool
    {
        if ($user->hasAnyRole([UserRole::SuperAdmin->value, UserRole::AdminSales->value, UserRole::OperationsManager->value, UserRole::Finance->value])) {
            return true;
        }

        if ($user->isCustomer()) {
            return $order->customer_id === $user->id;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->can('orders.create') || $user->isCustomer() || $user->hasRole(UserRole::SuperAdmin->value);
    }

    public function review(User $user, Order $order): bool
    {
        return $user->hasAnyRole([UserRole::SuperAdmin->value, UserRole::AdminSales->value, UserRole::OperationsManager->value]);
    }

    public function cancel(User $user, Order $order): bool
    {
        if ($user->hasAnyRole([UserRole::SuperAdmin->value, UserRole::AdminSales->value])) {
            return true;
        }

        return $user->isCustomer() && $order->customer_id === $user->id;
    }
}
