<?php

namespace App\Modules\Catalog\Actions;

use App\Modules\Catalog\Models\ServiceItem;
use App\Shared\Support\AuditLogger;
use App\Shared\Support\Money;
use Illuminate\Support\Facades\DB;

class SaveServiceItemAction
{
    /**
     * @param  array{category_id: string, sku: string, name: string, unit: string, unit_price: string|int|float, cost_price?: string|int|float, description?: ?string, is_active?: bool}  $data
     */
    public function execute(array $data, ?ServiceItem $item = null): ServiceItem
    {
        return DB::transaction(function () use ($data, $item): ServiceItem {
            $payload = [
                'category_id' => $data['category_id'],
                'sku' => strtoupper(trim($data['sku'])),
                'name' => $data['name'],
                'unit' => $data['unit'],
                'unit_price' => Money::fromCents(Money::toCents($data['unit_price'])),
                'cost_price' => Money::fromCents(Money::toCents($data['cost_price'] ?? 0)),
                'description' => $data['description'] ?? null,
                'is_active' => (bool) ($data['is_active'] ?? true),
            ];

            if ($item) {
                $old = $item->only(['name', 'unit_price', 'cost_price', 'is_active']);
                $item->update($payload);
                AuditLogger::log('catalog.item.updated', $item, $old, $payload);

                return $item->fresh();
            }

            $created = ServiceItem::query()->create($payload);
            AuditLogger::log('catalog.item.created', $created, null, $payload);

            return $created;
        });
    }
}
