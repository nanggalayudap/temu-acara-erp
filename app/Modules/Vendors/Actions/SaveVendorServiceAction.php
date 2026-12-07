<?php

namespace App\Modules\Vendors\Actions;

use App\Modules\Vendors\Models\Vendor;
use App\Modules\Vendors\Models\VendorService;
use App\Shared\Support\Money;
use Illuminate\Support\Facades\DB;

class SaveVendorServiceAction
{
    /**
     * @param  array{service_name: string, unit: string, base_rate: string|int|float, description?: ?string, is_active?: bool}  $data
     */
    public function execute(Vendor $vendor, array $data): VendorService
    {
        return DB::transaction(function () use ($vendor, $data): VendorService {
            return VendorService::query()->create([
                'vendor_id' => $vendor->id,
                'service_name' => $data['service_name'],
                'unit' => $data['unit'],
                'base_rate' => Money::fromCents(Money::toCents($data['base_rate'])),
                'description' => $data['description'] ?? null,
                'is_active' => (bool) ($data['is_active'] ?? true),
            ]);
        });
    }
}
