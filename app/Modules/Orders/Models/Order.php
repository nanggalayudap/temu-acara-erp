<?php

namespace App\Modules\Orders\Models;

use App\Models\User;
use App\Modules\Agreements\Models\Agreement;
use App\Modules\Catalog\Models\ServicePackage;
use App\Modules\Notifications\Models\Attachment;
use App\Modules\Quotations\Models\Quotation;
use App\Shared\Enums\OrderStatus;
use App\Shared\Support\HasUuidPrimaryKey;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Order extends Model
{
    use HasUuidPrimaryKey;

    protected $fillable = [
        'order_number',
        'customer_id',
        'package_id',
        'event_name',
        'event_type',
        'event_date',
        'event_end_date',
        'location',
        'estimated_guests',
        'budget_estimate',
        'requirements',
        'notes',
        'status',
        'reviewed_by',
        'conflict_warning',
    ];

    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'event_end_date' => 'date',
            'estimated_guests' => 'integer',
            'budget_estimate' => 'decimal:2',
            'status' => OrderStatus::class,
            'conflict_warning' => 'boolean',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(ServicePackage::class, 'package_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class, 'order_id')->orderByDesc('created_at');
    }

    public function quotations(): HasMany
    {
        return $this->hasMany(Quotation::class, 'order_id')->orderByDesc('version');
    }

    public function agreement(): HasOne
    {
        return $this->hasOne(Agreement::class, 'order_id');
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }
}
