<?php

namespace App\Modules\Finance\Actions;

use App\Models\User;
use App\Modules\Agreements\Models\Agreement;
use App\Modules\Finance\Models\Invoice;
use App\Shared\Enums\InvoiceStatus;
use App\Shared\Support\AuditLogger;
use App\Shared\Support\DocumentNumberGenerator;
use App\Shared\Support\Money;
use Illuminate\Support\Facades\DB;

class CreateInvoiceAction
{
    /**
     * @param  array{type: string, subtotal: string|int|float, tax_amount?: string|int|float|null, due_date: string, notes?: ?string, issue_immediately?: bool}  $data
     */
    public function execute(Agreement $agreement, User $actor, array $data): Invoice
    {
        return DB::transaction(function () use ($agreement, $actor, $data): Invoice {
            $subtotal = Money::fromCents(Money::toCents($data['subtotal']));
            $taxAmount = Money::fromCents(Money::toCents($data['tax_amount'] ?? 0));
            $totalAmount = Money::add($subtotal, $taxAmount);
            $issueNow = (bool) ($data['issue_immediately'] ?? false);

            $invoice = Invoice::query()->create([
                'invoice_number' => DocumentNumberGenerator::generate('INV', 'invoices', 'invoice_number'),
                'agreement_id' => $agreement->id,
                'customer_id' => $agreement->customer_id,
                'type' => $data['type'],
                'status' => $issueNow ? InvoiceStatus::Issued : InvoiceStatus::Draft,
                'issue_date' => $issueNow ? now()->toDateString() : null,
                'due_date' => $data['due_date'],
                'subtotal' => $subtotal,
                'tax_amount' => $taxAmount,
                'total_amount' => $totalAmount,
                'paid_amount' => '0.00',
                'balance_due' => $totalAmount,
                'notes' => $data['notes'] ?? null,
                'issued_by' => $issueNow ? $actor->id : null,
            ]);

            AuditLogger::log('invoice.created', $invoice, null, [
                'invoice_number' => $invoice->invoice_number,
                'type' => $invoice->type->value,
                'status' => $invoice->status->value,
                'total_amount' => $invoice->total_amount,
            ], $actor->id);

            return $invoice;
        });
    }
}
