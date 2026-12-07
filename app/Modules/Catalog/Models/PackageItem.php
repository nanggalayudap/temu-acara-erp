<?php

namespace App\Modules\Catalog\Models;

use App\Shared\Support\HasUuidPrimaryKey;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PackageItem extends Model
{
    use HasUuidPrimaryKey;

    protected $fillable = [
        'package_id',
        'service_item_id',
        'quantity',
        'custom_price',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'custom_price' => 'decimal:2',
        ];
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(ServicePackage::class, 'package_id');
    }

    public function serviceItem(): BelongsTo
    {
        return $this->belongsTo(ServiceItem::class, 'service_item_id');
    }
}
