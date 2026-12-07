<?php

namespace App\Modules\Quotations\Actions;

use App\Models\User;
use App\Modules\Quotations\Models\Quotation;
use App\Shared\Enums\QuotationStatus;
use App\Shared\Exceptions\ImmutableDocumentException;
use App\Shared\Support\AuditLogger;
use Illuminate\Support\Facades\DB;

class ApproveQuotationAction
{
    public function execute(Quotation $quotation, User $manager): Quotation
    {
        if ($quotation->status === QuotationStatus::Accepted) {
            throw new ImmutableDocumentException('Quotation', 'Quotation yang sudah disetujui bersifat final.');
        }

        return DB::transaction(function () use ($quotation, $manager): Quotation {
            $quotation->update([
                'approved_by' => $manager->id,
                'approved_at' => now(),
            ]);

            AuditLogger::log('quotation.approved', $quotation, null, [
                'approved_by' => $manager->id,
                'approved_at' => $quotation->approved_at?->toIso8601String(),
            ], $manager->id);

            return $quotation->fresh();
        });
    }
}
