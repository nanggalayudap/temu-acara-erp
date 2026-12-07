<?php

namespace App\Modules\Quotations\Actions;

use App\Models\User;
use App\Modules\Quotations\Models\Quotation;
use App\Modules\Quotations\Models\QuotationComment;
use Illuminate\Support\Facades\DB;

class AddQuotationCommentAction
{
    public function execute(Quotation $quotation, User $user, string $comment, bool $isInternal = false): QuotationComment
    {
        return DB::transaction(function () use ($quotation, $user, $comment, $isInternal): QuotationComment {
            return QuotationComment::query()->create([
                'quotation_id' => $quotation->id,
                'user_id' => $user->id,
                'comment' => $comment,
                'is_internal' => $user->isCustomer() ? false : $isInternal,
            ]);
        });
    }
}
