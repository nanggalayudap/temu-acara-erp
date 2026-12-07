<?php

namespace App\Modules\Orders\Actions;

use App\Models\User;
use App\Modules\Notifications\TemuAcaraNotification;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderStatusHistory;
use App\Shared\Enums\OrderStatus;
use App\Shared\Exceptions\InvalidStateTransitionException;
use App\Shared\Support\AuditLogger;
use Illuminate\Support\Facades\DB;

class TransitionOrderStatusAction
{
    public function execute(Order $order, OrderStatus $targetStatus, User $actor, ?string $notes = null): Order
    {
        $currentStatus = $order->status;

        if (! $currentStatus->canTransitionTo($targetStatus)) {
            throw new InvalidStateTransitionException('Order', $currentStatus->value, $targetStatus->value);
        }

        return DB::transaction(function () use ($order, $currentStatus, $targetStatus, $actor, $notes): Order {
            $updateData = ['status' => $targetStatus];

            if ($targetStatus === OrderStatus::UnderReview && $order->reviewed_by === null) {
                $updateData['reviewed_by'] = $actor->id;
            }

            $order->update($updateData);

            OrderStatusHistory::query()->create([
                'order_id' => $order->id,
                'from_status' => $currentStatus->value,
                'to_status' => $targetStatus->value,
                'changed_by' => $actor->id,
                'notes' => $notes,
            ]);

            AuditLogger::log('order.status_changed', $order, ['status' => $currentStatus->value], [
                'status' => $targetStatus->value,
                'notes' => $notes,
            ], $actor->id);

            if ($order->customer && $order->customer_id !== $actor->id) {
                $order->customer->notify(new TemuAcaraNotification(
                    title: "Status Order {$order->order_number}: {$targetStatus->label()}",
                    message: $notes ? "Status order Anda diperbarui menjadi {$targetStatus->label()}. Catatan: {$notes}" : "Status order Anda diperbarui menjadi {$targetStatus->label()}.",
                    actionUrl: "/orders/{$order->id}",
                    category: 'order',
                ));
            }

            return $order->fresh();
        });
    }
}
