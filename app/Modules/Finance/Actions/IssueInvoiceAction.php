<?php

namespace App\Modules\Finance\Actions;

use App\Models\User;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Notifications\TemuAcaraNotification;
use App\Shared\Enums\InvoiceStatus;
use App\Shared\Exceptions\ImmutableDocumentException;
use App\Shared\Support\AuditLogger;
use Illuminate\Support\Facades\DB;

class IssueInvoiceAction
{
    public function execute(Invoice $invoice, User $actor): Invoice
    {
        if ($invoice->status !== InvoiceStatus::Draft) {
            throw new ImmutableDocumentException('Invoice', 'Hanya invoice berstatus draft yang dapat diterbitkan.');
        }

        return DB::transaction(function () use ($invoice, $actor): Invoice {
            $invoice->update([
                'status' => InvoiceStatus::Issued,
                'issue_date' => now()->toDateString(),
                'issued_by' => $actor->id,
            ]);

            AuditLogger::log('invoice.issued', $invoice, ['status' => InvoiceStatus::Draft->value], [
                'status' => InvoiceStatus::Issued->value,
            ], $actor->id);

            if ($invoice->customer) {
                $invoice->customer->notify(new TemuAcaraNotification(
                    title: "Invoice {$invoice->invoice_number} Diterbitkan",
                    message: 'Invoice sebesar Rp '.number_format((float) $invoice->total_amount, 0, ',', '.')." jatuh tempo pada {$invoice->due_date->format('d M Y')}.",
                    actionUrl: "/invoices/{$invoice->id}",
                    category: 'finance',
                ));
            }

            return $invoice->fresh();
        });
    }
}
