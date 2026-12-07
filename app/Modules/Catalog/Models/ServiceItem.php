<?php

namespace App\Modules\Catalog\Models;

use App\Shared\Support\HasUuidPrimaryKey;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServiceItem extends Model
{
    use HasUuidPrimaryKey;

    protected $fillable = [
        'category_id',
        'sku',
        'name',
        'unit',
        'unit_price',
        'cost_price',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:2',
            'cost_price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class, 'category_id');
    }

    public function packageItems(): HasMany
    {
        return $this->hasMany(PackageItem::class, 'service_item_id');
    }
}
