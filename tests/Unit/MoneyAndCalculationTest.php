<?php

namespace Tests\Unit;

use App\Shared\Enums\OrderStatus;
use App\Shared\Enums\ProjectStatus;
use App\Shared\Support\Money;
use PHPUnit\Framework\TestCase;

class MoneyAndCalculationTest extends TestCase
{
    public function test_money_calculations_are_exact_without_floating_point_drift(): void
    {
        $subtotal = Money::multiply('350000.00', '200');
        $this->assertSame('70000000.00', $subtotal);

        $afterDiscount = Money::subtract($subtotal, '2000000.00');
        $this->assertSame('68000000.00', $afterDiscount);

        $tax = Money::percentage($afterDiscount, '11.00');
        $this->assertSame('7480000.00', $tax);

        $total = Money::add($afterDiscount, $tax);
        $this->assertSame('75480000.00', $total);

        $dp = Money::percentage($total, '30.00');
        $this->assertSame('22644000.00', $dp);
    }

    public function test_order_and_project_state_machines_enforce_valid_transitions(): void
    {
        $this->assertTrue(OrderStatus::Submitted->canTransitionTo(OrderStatus::UnderReview));
        $this->assertFalse(OrderStatus::Submitted->canTransitionTo(OrderStatus::Accepted));
        $this->assertFalse(OrderStatus::Accepted->canTransitionTo(OrderStatus::Cancelled));

        $this->assertTrue(ProjectStatus::Planned->canTransitionTo(ProjectStatus::Ongoing));
        $this->assertFalse(ProjectStatus::Completed->canTransitionTo(ProjectStatus::Ongoing));
    }
}
