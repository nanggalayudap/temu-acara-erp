<?php

namespace App\Modules\Catalog\Actions;

use App\Modules\Catalog\Models\PackageItem;
use App\Modules\Catalog\Models\ServicePackage;
use App\Shared\Support\AuditLogger;
use App\Shared\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SaveServicePackageAction
{
    /**
     * @param  array{category_id: string, name: string, base_price: string|int|float, capacity_min?: ?int, capacity_max?: ?int, description?: ?string, is_available?: bool}  $data
     * @param  array<int, array{service_item_id: string, quantity: string|int|float, custom_price?: string|int|float|null}>  $items
     */
    public function execute(array $data, array $items = [], ?ServicePackage $package = null): ServicePackage
    {
        return DB::transaction(function () use ($data, $items, $package): ServicePackage {
            $payload = [
                'category_id' => $data['category_id'],
                'name' => $data['name'],
                'slug' => Str::slug($data['name']).($package ? '' : '-'.Str::lower(Str::random(4))),
                'base_price' => Money::fromCents(Money::toCents($data['base_price'])),
                'capacity_min' => $data['capacity_min'] ?? null,
                'capacity_max' => $data['capacity_max'] ?? null,
                'description' => $data['description'] ?? null,
                'is_available' => (bool) ($data['is_available'] ?? true),
            ];

            if ($package) {
                $old = $package->only(['name', 'base_price', 'is_available']);
                unset($payload['slug']);
                $package->update($payload);
                $action = 'catalog.package.updated';
            } else {
                $package = ServicePackage::query()->create($payload);
                $old = null;
                $action = 'catalog.package.created';
            }

            if ($items !== []) {
                $package->packageItems()->delete();
                foreach ($items as $item) {
                    PackageItem::query()->create([
                        'package_id' => $package->id,
                        'service_item_id' => $item['service_item_id'],
                        'quantity' => $item['quantity'],
                        'custom_price' => isset($item['custom_price']) && $item['custom_price'] !== ''
                            ? Money::fromCents(Money::toCents($item['custom_price']))
                            : null,
                    ]);
                }
            }

            AuditLogger::log($action, $package, $old, $payload);

            return $package->fresh(['packageItems.serviceItem']);
        });
    }
}
