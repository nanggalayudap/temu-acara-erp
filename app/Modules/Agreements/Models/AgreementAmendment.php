<?php

namespace App\Modules\Agreements\Models;

use App\Models\User;
use App\Shared\Support\HasUuidPrimaryKey;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgreementAmendment extends Model
{
    use HasUuidPrimaryKey;

    protected $fillable = [
        'agreement_id',
        'amendment_number',
        'title',
        'description',
        'amount_delta',
        'new_total_amount',
        'status',
        'requested_by',
        'approved_by',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'amount_delta' => 'decimal:2',
            'new_total_amount' => 'decimal:2',
            'approved_at' => 'datetime',
        ];
    }

    public function agreement(): BelongsTo
    {
        return $this->belongsTo(Agreement::class, 'agreement_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
