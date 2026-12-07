<?php

namespace App\Modules\Orders\Actions;

use App\Models\User;
use App\Modules\Notifications\TemuAcaraNotification;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderStatusHistory;
use App\Modules\Projects\Models\Project;
use App\Shared\Enums\OrderStatus;
use App\Shared\Enums\ProjectStatus;
use App\Shared\Enums\UserRole;
use App\Shared\Support\AuditLogger;
use App\Shared\Support\DocumentNumberGenerator;
use App\Shared\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class CreateOrderAction
{
    /**
     * @param  array{package_id?: ?string, event_name: string, event_type: string, event_date: string, event_end_date?: ?string, location: string, estimated_guests: int, budget_estimate?: string|int|float|null, requirements?: ?string, notes?: ?string}  $data
     */
    public function execute(User $customer, array $data): Order
    {
        return DB::transaction(function () use ($customer, $data): Order {
            $hasOrderConflict = Order::query()
                ->whereDate('event_date', $data['event_date'])
                ->whereIn('status', [
                    OrderStatus::UnderReview->value,
                    OrderStatus::Quoted->value,
                    OrderStatus::Accepted->value,
                ])
                ->exists();

            $hasProjectConflict = Project::query()
                ->whereDate('event_date', $data['event_date'])
                ->whereIn('status', [
                    ProjectStatus::Planned->value,
                    ProjectStatus::Ongoing->value,
                ])
                ->exists();

            $order = Order::query()->create([
                'order_number' => DocumentNumberGenerator::generate('ORD', 'orders', 'order_number'),
                'customer_id' => $customer->id,
                'package_id' => $data['package_id'] ?? null,
                'event_name' => $data['event_name'],
                'event_type' => $data['event_type'],
                'event_date' => $data['event_date'],
                'event_end_date' => $data['event_end_date'] ?? null,
                'location' => $data['location'],
                'estimated_guests' => (int) $data['estimated_guests'],
                'budget_estimate' => isset($data['budget_estimate']) && $data['budget_estimate'] !== ''
                    ? Money::fromCents(Money::toCents($data['budget_estimate']))
                    : null,
                'requirements' => $data['requirements'] ?? null,
                'notes' => $data['notes'] ?? null,
                'status' => OrderStatus::Submitted,
                'conflict_warning' => $hasOrderConflict || $hasProjectConflict,
            ]);

            OrderStatusHistory::query()->create([
                'order_id' => $order->id,
                'from_status' => null,
                'to_status' => OrderStatus::Submitted->value,
                'changed_by' => $customer->id,
                'notes' => 'Order baru dibuat oleh pelanggan.',
            ]);

            AuditLogger::log('order.created', $order, null, [
                'order_number' => $order->order_number,
                'event_date' => $order->event_date->toDateString(),
                'conflict_warning' => $order->conflict_warning,
            ], $customer->id);

            $salesUsers = User::role([UserRole::SuperAdmin->value, UserRole::AdminSales->value])
                ->where('is_active', true)
                ->get();

            if ($salesUsers->isNotEmpty()) {
                Notification::send($salesUsers, new TemuAcaraNotification(
                    title: "Order Baru {$order->order_number}",
                    message: "Pelanggan {$customer->name} mengajukan order untuk {$order->event_name} pada {$order->event_date->format('d M Y')}.",
                    actionUrl: "/orders/{$order->id}",
                    category: 'order',
                ));
            }

            return $order;
        });
    }
}
