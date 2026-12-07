<?php

namespace App\Modules\Agreements\Actions;

use App\Models\User;
use App\Modules\Agreements\Models\Agreement;
use App\Modules\Agreements\Models\AgreementAmendment;
use App\Shared\Enums\AgreementStatus;
use App\Shared\Exceptions\DomainException;
use App\Shared\Support\AuditLogger;
use App\Shared\Support\DocumentNumberGenerator;
use App\Shared\Support\Money;
use Illuminate\Support\Facades\DB;

class ManageAmendmentAction
{
    public function request(Agreement $agreement, User $actor, string $title, string $description, string|int|float $amountDelta): AgreementAmendment
    {
        if ($agreement->status === AgreementStatus::Terminated) {
            throw new DomainException('Adendum tidak dapat diajukan pada perjanjian yang sudah dihentikan.');
        }

        return DB::transaction(function () use ($agreement, $actor, $title, $description, $amountDelta): AgreementAmendment {
            $newTotal = Money::add($agreement->total_amount, $amountDelta);
            if (Money::compare($newTotal, '0.00') < 0) {
                throw new DomainException('Total nilai perjanjian setelah adendum tidak boleh negatif.');
            }

            $amendment = AgreementAmendment::query()->create([
                'agreement_id' => $agreement->id,
                'amendment_number' => DocumentNumberGenerator::generate('AMD', 'agreement_amendments', 'amendment_number'),
                'title' => $title,
                'description' => $description,
                'amount_delta' => Money::fromCents(Money::toCents($amountDelta)),
                'new_total_amount' => $newTotal,
                'status' => 'pending',
                'requested_by' => $actor->id,
            ]);

            AuditLogger::log('agreement.amendment_requested', $amendment, null, [
                'amendment_number' => $amendment->amendment_number,
                'amount_delta' => $amendment->amount_delta,
                'new_total_amount' => $amendment->new_total_amount,
            ], $actor->id);

            return $amendment;
        });
    }

    public function approve(AgreementAmendment $amendment, User $approver): AgreementAmendment
    {
        if ($amendment->status !== 'pending') {
            throw new DomainException('Adendum ini sudah diproses.');
        }

        return DB::transaction(function () use ($amendment, $approver): AgreementAmendment {
            $agreement = $amendment->agreement;
            $oldTotal = $agreement->total_amount;
            $newTotal = Money::add($agreement->total_amount, $amendment->amount_delta);

            $amendment->update([
                'status' => 'approved',
                'new_total_amount' => $newTotal,
                'approved_by' => $approver->id,
                'approved_at' => now(),
            ]);

            $agreement->update([
                'status' => AgreementStatus::Amended,
                'total_amount' => $newTotal,
            ]);

            AuditLogger::log('agreement.amendment_approved', $agreement, ['total_amount' => $oldTotal], [
                'total_amount' => $newTotal,
                'amendment_number' => $amendment->amendment_number,
            ], $approver->id);

            return $amendment->fresh();
        });
    }
}
