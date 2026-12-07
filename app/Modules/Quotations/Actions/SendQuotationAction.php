<?php

namespace App\Modules\Quotations\Actions;

use App\Models\User;
use App\Modules\Notifications\TemuAcaraNotification;
use App\Modules\Orders\Actions\TransitionOrderStatusAction;
use App\Modules\Quotations\Models\Quotation;
use App\Shared\Enums\OrderStatus;
use App\Shared\Enums\QuotationStatus;
use App\Shared\Exceptions\DomainException;
use App\Shared\Exceptions\InvalidStateTransitionException;
use App\Shared\Support\AuditLogger;
use Illuminate\Support\Facades\DB;

class SendQuotationAction
{
    public function __construct(
        private readonly TransitionOrderStatusAction $transitionOrderStatus,
    ) {}

    public function execute(Quotation $quotation, User $actor): Quotation
    {
        if (! $quotation->status->canTransitionTo(QuotationStatus::Sent)) {
            throw new InvalidStateTransitionException('Quotation', $quotation->status->value, QuotationStatus::Sent->value);
        }

        if ($quotation->requires_manager_approval && $quotation->approved_by === null) {
            throw new DomainException('Quotation ini memerlukan approval Operations Manager sebelum dikirim ke pelanggan.');
        }

        return DB::transaction(function () use ($quotation, $actor): Quotation {
            $quotation->update(['status' => QuotationStatus::Sent]);

            $order = $quotation->order;
            if ($order->status === OrderStatus::Submitted) {
                $this->transitionOrderStatus->execute($order, OrderStatus::UnderReview, $actor, 'Order ditinjau untuk pengiriman quotation.');
                $order->refresh();
            }

            if (in_array($order->status, [OrderStatus::UnderReview, OrderStatus::WaitingCustomer], true)) {
                $this->transitionOrderStatus->execute($order, OrderStatus::Quoted, $actor, "Quotation {$quotation->quotation_number} v{$quotation->version} dikirim.");
            }

            AuditLogger::log('quotation.sent', $quotation, ['status' => QuotationStatus::Draft->value], [
                'status' => QuotationStatus::Sent->value,
            ], $actor->id);

            if ($order->customer) {
                $order->customer->notify(new TemuAcaraNotification(
                    title: "Quotation {$quotation->quotation_number} (v{$quotation->version}) Tersedia",
                    message: "Penawaran untuk acara {$order->event_name} telah dikirim. Silakan tinjau, minta revisi, atau setujui penawaran.",
                    actionUrl: "/quotations/{$quotation->id}",
                    category: 'quotation',
                ));
            }

            return $quotation->fresh();
        });
    }
}
