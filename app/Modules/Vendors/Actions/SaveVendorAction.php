<?php

namespace App\Modules\Vendors\Actions;

use App\Modules\Vendors\Models\Vendor;
use App\Shared\Support\AuditLogger;
use Illuminate\Support\Facades\DB;

class SaveVendorAction
{
    /**
     * @param  array{user_id?: ?int, company_name: string, contact_name: string, email: string, phone: string, category: string, address?: ?string, npwp?: ?string, is_active?: bool}  $data
     */
    public function execute(array $data, ?Vendor $vendor = null): Vendor
    {
        return DB::transaction(function () use ($data, $vendor): Vendor {
            $payload = [
                'user_id' => $data['user_id'] ?? null,
                'company_name' => $data['company_name'],
                'contact_name' => $data['contact_name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'category' => $data['category'],
                'address' => $data['address'] ?? null,
                'npwp' => $data['npwp'] ?? null,
                'is_active' => (bool) ($data['is_active'] ?? true),
            ];

            if ($vendor) {
                $old = $vendor->only(['company_name', 'category', 'is_active']);
                $vendor->update($payload);
                AuditLogger::log('vendor.updated', $vendor, $old, $payload);

                return $vendor->fresh();
            }

            $created = Vendor::query()->create($payload);
            AuditLogger::log('vendor.created', $created, null, $payload);

            return $created;
        });
    }
}
