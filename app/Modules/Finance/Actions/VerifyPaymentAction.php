<?php

namespace App\Modules\Finance\Actions;

use App\Models\User;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Models\Payment;
use App\Shared\Enums\InvoiceStatus;
use App\Shared\Enums\InvoiceType;
use App\Shared\Enums\PaymentStatus;
use App\Shared\Exceptions\DomainException;
use App\Shared\Support\AuditLogger;
use App\Shared\Support\Money;
use Illuminate\Support\Facades\DB;

class VerifyPaymentAction
{
    public function verify(Payment $payment, User $verifier): Payment
    {
        if ($payment->status !== PaymentStatus::Pending) {
            throw new DomainException('Hanya pembayaran berstatus pending yang dapat diverifikasi.');
        }

        return DB::transaction(function () use ($payment, $verifier): Payment {
            $payment->update([
                'status' => PaymentStatus::Verified,
                'verified_by' => $verifier->id,
                'verified_at' => now(),
            ]);

            $this->recalculateInvoiceBalance($payment->invoice, $verifier);

            AuditLogger::log('payment.verified', $payment, ['status' => PaymentStatus::Pending->value], [
                'status' => PaymentStatus::Verified->value,
            ], $verifier->id);

            return $payment->fresh();
        });
    }

    public function reject(Payment $payment, User $verifier, string $reason): Payment
    {
        if ($payment->status !== PaymentStatus::Pending) {
            throw new DomainException('Hanya pembayaran berstatus pending yang dapat ditolak.');
        }

        return DB::transaction(function () use ($payment, $verifier, $reason): Payment {
            $payment->update([
                'status' => PaymentStatus::Rejected,
                'verified_by' => $verifier->id,
                'verified_at' => now(),
                'rejection_reason' => $reason,
            ]);

            AuditLogger::log('payment.rejected', $payment, ['status' => PaymentStatus::Pending->value], [
                'status' => PaymentStatus::Rejected->value,
                'rejection_reason' => $reason,
            ], $verifier->id);

            return $payment->fresh();
        });
    }

    private function recalculateInvoiceBalance(Invoice $invoice, User $verifier): void
    {
        $verifiedSumCents = 0;
        $verifiedPayments = $invoice->payments()
            ->where('status', PaymentStatus::Verified->value)
            ->get();

        foreach ($verifiedPayments as $verified) {
            $verifiedSumCents += Money::toCents($verified->amount);
        }

        $paidAmount = Money::fromCents($verifiedSumCents);
        $totalCents = Money::toCents($invoice->total_amount);
        $balanceCents = max(0, $totalCents - $verifiedSumCents);
        $balanceDue = Money::fromCents($balanceCents);

        $newStatus = match (true) {
            $balanceCents === 0 && $totalCents > 0 => InvoiceStatus::Paid,
            $verifiedSumCents > 0 => InvoiceStatus::PartiallyPaid,
            default => $invoice->status,
        };

        $invoice->update([
            'paid_amount' => $paidAmount,
            'balance_due' => $balanceDue,
            'status' => $newStatus,
        ]);

        if ($invoice->type === InvoiceType::DownPayment && $newStatus === InvoiceStatus::Paid) {
            $project = $invoice->agreement?->project;
            if ($project && ! $project->dp_verified) {
                $project->update(['dp_verified' => true]);
                AuditLogger::log('project.dp_verified', $project, ['dp_verified' => false], ['dp_verified' => true], $verifier->id);
            }
        }
    }
}
