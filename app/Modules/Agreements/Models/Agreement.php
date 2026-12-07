<?php

namespace App\Modules\Agreements\Models;

use App\Models\User;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Orders\Models\Order;
use App\Modules\Projects\Models\Project;
use App\Modules\Quotations\Models\Quotation;
use App\Shared\Enums\AgreementStatus;
use App\Shared\Support\HasUuidPrimaryKey;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Agreement extends Model
{
    use HasUuidPrimaryKey;

    protected $fillable = [
        'agreement_number',
        'order_id',
        'quotation_id',
        'quotation_version',
        'customer_id',
        'status',
        'total_amount',
        'dp_percentage',
        'dp_amount',
        'terms_and_conditions',
        'accepted_by',
        'accepted_at',
        'acceptance_metadata',
        'pdf_path',
    ];

    protected function casts(): array
    {
        return [
            'quotation_version' => 'integer',
            'status' => AgreementStatus::class,
            'total_amount' => 'decimal:2',
            'dp_percentage' => 'decimal:2',
            'dp_amount' => 'decimal:2',
            'accepted_at' => 'datetime',
            'acceptance_metadata' => 'array',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class, 'quotation_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function acceptedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'accepted_by');
    }

    public function amendments(): HasMany
    {
        return $this->hasMany(AgreementAmendment::class, 'agreement_id')->orderByDesc('created_at');
    }

    public function project(): HasOne
    {
        return $this->hasOne(Project::class, 'agreement_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'agreement_id')->orderBy('due_date');
    }
}
