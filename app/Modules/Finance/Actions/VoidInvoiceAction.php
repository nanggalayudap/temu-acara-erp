<?php

namespace App\Modules\Finance\Actions;

use App\Models\User;
use App\Modules\Finance\Models\Invoice;
use App\Shared\Enums\InvoiceStatus;
use App\Shared\Enums\PaymentStatus;
use App\Shared\Exceptions\DomainException;
use App\Shared\Exceptions\ImmutableDocumentException;
use App\Shared\Support\AuditLogger;
use Illuminate\Support\Facades\DB;

class VoidInvoiceAction
{
    public function execute(Invoice $invoice, User $actor, string $reason): Invoice
    {
        if ($invoice->status === InvoiceStatus::Void) {
            throw new ImmutableDocumentException('Invoice', 'Invoice ini sudah berstatus void.');
        }

        $hasVerifiedPayments = $invoice->payments()->where('status', PaymentStatus::Verified->value)->exists();
        if ($hasVerifiedPayments) {
            throw new DomainException('Invoice yang sudah memiliki pembayaran terverifikasi tidak dapat di-void.');
        }

        return DB::transaction(function () use ($invoice, $actor, $reason): Invoice {
            $oldStatus = $invoice->status->value;

            $invoice->update([
                'status' => InvoiceStatus::Void,
                'voided_by' => $actor->id,
                'voided_at' => now(),
                'void_reason' => $reason,
            ]);

            AuditLogger::log('invoice.voided', $invoice, ['status' => $oldStatus], [
                'status' => InvoiceStatus::Void->value,
                'void_reason' => $reason,
            ], $actor->id);

            return $invoice->fresh();
        });
    }
}
