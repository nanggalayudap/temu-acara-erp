<?php

namespace App\Modules\Quotations\Actions;

use App\Models\User;
use App\Modules\Agreements\Actions\CreateAgreementFromQuotationAction;
use App\Modules\Agreements\Models\Agreement;
use App\Modules\Orders\Actions\TransitionOrderStatusAction;
use App\Modules\Quotations\Models\Quotation;
use App\Modules\Quotations\Models\QuotationComment;
use App\Shared\Enums\OrderStatus;
use App\Shared\Enums\QuotationStatus;
use App\Shared\Exceptions\ImmutableDocumentException;
use App\Shared\Exceptions\InvalidStateTransitionException;
use App\Shared\Support\AuditLogger;
use Illuminate\Support\Facades\DB;

class RespondQuotationAction
{
    public function __construct(
        private readonly CreateAgreementFromQuotationAction $createAgreement,
        private readonly TransitionOrderStatusAction $transitionOrderStatus,
    ) {}

    /**
     * @param  array<string, mixed>  $acceptanceMetadata
     */
    public function accept(Quotation $quotation, User $customer, array $acceptanceMetadata = []): Agreement
    {
        if ($quotation->status === QuotationStatus::Accepted) {
            throw new ImmutableDocumentException('Quotation', 'Quotation ini sudah disetujui sebelumnya.');
        }

        if (! $quotation->status->canTransitionTo(QuotationStatus::Accepted)) {
            throw new InvalidStateTransitionException('Quotation', $quotation->status->value, QuotationStatus::Accepted->value);
        }

        return DB::transaction(function () use ($quotation, $customer, $acceptanceMetadata): Agreement {
            $quotation->update(['status' => QuotationStatus::Accepted]);

            // Expire other non-final versions of the same order
            Quotation::query()
                ->where('order_id', $quotation->order_id)
                ->where('id', '!=', $quotation->id)
                ->whereIn('status', [QuotationStatus::Draft->value, QuotationStatus::Sent->value, QuotationStatus::RevisionRequested->value])
                ->update(['status' => QuotationStatus::Expired->value]);

            $order = $quotation->order;
            if ($order->status->canTransitionTo(OrderStatus::Accepted)) {
                $this->transitionOrderStatus->execute($order, OrderStatus::Accepted, $customer, "Quotation {$quotation->quotation_number} v{$quotation->version} disetujui.");
            }

            AuditLogger::log('quotation.accepted', $quotation, ['status' => QuotationStatus::Sent->value], [
                'status' => QuotationStatus::Accepted->value,
            ], $customer->id);

            return $this->createAgreement->execute($quotation->fresh(), $customer, $acceptanceMetadata);
        });
    }

    public function requestRevision(Quotation $quotation, User $customer, string $reason): Quotation
    {
        if ($quotation->status === QuotationStatus::Accepted) {
            throw new ImmutableDocumentException('Quotation', 'Quotation yang sudah disetujui tidak dapat direvisi.');
        }

        if (! $quotation->status->canTransitionTo(QuotationStatus::RevisionRequested)) {
            throw new InvalidStateTransitionException('Quotation', $quotation->status->value, QuotationStatus::RevisionRequested->value);
        }

        return DB::transaction(function () use ($quotation, $customer, $reason): Quotation {
            $quotation->update(['status' => QuotationStatus::RevisionRequested]);

            QuotationComment::query()->create([
                'quotation_id' => $quotation->id,
                'user_id' => $customer->id,
                'comment' => "[Permintaan Revisi] {$reason}",
                'is_internal' => false,
            ]);

            $order = $quotation->order;
            if ($order->status->canTransitionTo(OrderStatus::UnderReview)) {
                $this->transitionOrderStatus->execute($order, OrderStatus::UnderReview, $customer, "Pelanggan meminta revisi quotation v{$quotation->version}.");
            }

            AuditLogger::log('quotation.revision_requested', $quotation, ['status' => QuotationStatus::Sent->value], [
                'status' => QuotationStatus::RevisionRequested->value,
                'reason' => $reason,
            ], $customer->id);

            return $quotation->fresh();
        });
    }

    public function reject(Quotation $quotation, User $customer, ?string $reason = null): Quotation
    {
        if ($quotation->status === QuotationStatus::Accepted) {
            throw new ImmutableDocumentException('Quotation', 'Quotation yang sudah disetujui tidak dapat ditolak.');
        }

        if (! $quotation->status->canTransitionTo(QuotationStatus::Rejected)) {
            throw new InvalidStateTransitionException('Quotation', $quotation->status->value, QuotationStatus::Rejected->value);
        }

        return DB::transaction(function () use ($quotation, $customer, $reason): Quotation {
            $quotation->update(['status' => QuotationStatus::Rejected]);

            if ($reason) {
                QuotationComment::query()->create([
                    'quotation_id' => $quotation->id,
                    'user_id' => $customer->id,
                    'comment' => "[Penolakan] {$reason}",
                    'is_internal' => false,
                ]);
            }

            $order = $quotation->order;
            if ($order->status->canTransitionTo(OrderStatus::Rejected)) {
                $this->transitionOrderStatus->execute($order, OrderStatus::Rejected, $customer, $reason ?? 'Quotation ditolak oleh pelanggan.');
            }

            AuditLogger::log('quotation.rejected', $quotation, ['status' => QuotationStatus::Sent->value], [
                'status' => QuotationStatus::Rejected->value,
                'reason' => $reason,
            ], $customer->id);

            return $quotation->fresh();
        });
    }
}
