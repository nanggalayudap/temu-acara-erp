<?php

namespace App\Modules\Finance\Actions;

use App\Models\User;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Models\Payment;
use App\Shared\Enums\InvoiceStatus;
use App\Shared\Enums\PaymentStatus;
use App\Shared\Exceptions\DomainException;
use App\Shared\Support\AuditLogger;
use App\Shared\Support\DocumentNumberGenerator;
use App\Shared\Support\Money;
use Illuminate\Support\Facades\DB;

class RecordPaymentAction
{
    /**
     * @param  array{payment_reference: string, amount: string|int|float, payment_method: string, payment_date: string, notes?: ?string}  $data
     */
    public function execute(Invoice $invoice, User $actor, array $data): Payment
    {
        if (in_array($invoice->status, [InvoiceStatus::Draft, InvoiceStatus::Paid, InvoiceStatus::Void], true)) {
            throw new DomainException("Pembayaran tidak dapat dicatat untuk invoice berstatus {$invoice->status->label()}.");
        }

        $reference = trim($data['payment_reference']);
        $existing = Payment::query()->where('payment_reference', $reference)->first();
        if ($existing !== null) {
            // Idempotency check: if exact same invoice and reference exists, return it without duplicating
            if ($existing->invoice_id === $invoice->id) {
                return $existing;
            }

            throw new DomainException("Referensi pembayaran '{$reference}' sudah digunakan pada invoice lain.");
        }

        if (Money::compare($data['amount'], '0.00') <= 0) {
            throw new DomainException('Nominal pembayaran harus lebih besar dari nol.');
        }

        return DB::transaction(function () use ($invoice, $actor, $data, $reference): Payment {
            $payment = Payment::query()->create([
                'payment_number' => DocumentNumberGenerator::generate('PAY', 'payments', 'payment_number'),
                'invoice_id' => $invoice->id,
                'payment_reference' => $reference,
                'amount' => Money::fromCents(Money::toCents($data['amount'])),
                'payment_method' => $data['payment_method'],
                'payment_date' => $data['payment_date'],
                'status' => PaymentStatus::Pending,
                'notes' => $data['notes'] ?? null,
                'recorded_by' => $actor->id,
            ]);

            AuditLogger::log('payment.recorded', $payment, null, [
                'payment_number' => $payment->payment_number,
                'payment_reference' => $payment->payment_reference,
                'amount' => $payment->amount,
            ], $actor->id);

            return $payment;
        });
    }
}
