<?php

namespace App\Modules\Vendors\Models;

use App\Models\User;
use App\Modules\Tasks\Models\Task;
use App\Shared\Support\HasUuidPrimaryKey;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vendor extends Model
{
    use HasUuidPrimaryKey;

    protected $fillable = [
        'user_id',
        'company_name',
        'contact_name',
        'email',
        'phone',
        'category',
        'address',
        'npwp',
        'is_active',
        'rating_avg',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'rating_avg' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function services(): HasMany
    {
        return $this->hasMany(VendorService::class, 'vendor_id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'assigned_vendor_id');
    }
}
