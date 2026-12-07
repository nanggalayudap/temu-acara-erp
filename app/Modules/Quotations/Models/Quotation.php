<?php

namespace App\Modules\Quotations\Models;

use App\Models\User;
use App\Modules\Agreements\Models\Agreement;
use App\Modules\Orders\Models\Order;
use App\Shared\Enums\QuotationStatus;
use App\Shared\Support\HasUuidPrimaryKey;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Quotation extends Model
{
    use HasUuidPrimaryKey;

    protected $fillable = [
        'order_id',
        'quotation_number',
        'version',
        'status',
        'subtotal',
        'discount_amount',
        'discount_reason',
        'tax_rate',
        'tax_amount',
        'total_amount',
        'requires_manager_approval',
        'approved_by',
        'approved_at',
        'valid_until',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'status' => QuotationStatus::class,
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'requires_manager_approval' => 'boolean',
            'approved_at' => 'datetime',
            'valid_until' => 'date',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(QuotationItem::class, 'quotation_id')->orderBy('sort_order');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(QuotationComment::class, 'quotation_id')->orderBy('created_at');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function agreement(): HasOne
    {
        return $this->hasOne(Agreement::class, 'quotation_id');
    }
}
