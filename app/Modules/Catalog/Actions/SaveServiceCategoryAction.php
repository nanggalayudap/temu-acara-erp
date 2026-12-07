<?php

namespace App\Modules\Catalog\Actions;

use App\Modules\Catalog\Models\ServiceCategory;
use App\Shared\Support\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SaveServiceCategoryAction
{
    /**
     * @param  array{name: string, description?: ?string, is_active?: bool, sort_order?: int}  $data
     */
    public function execute(array $data, ?ServiceCategory $category = null): ServiceCategory
    {
        return DB::transaction(function () use ($data, $category): ServiceCategory {
            $payload = [
                'name' => $data['name'],
                'slug' => Str::slug($data['name']),
                'description' => $data['description'] ?? null,
                'is_active' => (bool) ($data['is_active'] ?? true),
                'sort_order' => (int) ($data['sort_order'] ?? 0),
            ];

            if ($category) {
                $old = $category->only(['name', 'is_active', 'sort_order']);
                $category->update($payload);
                AuditLogger::log('catalog.category.updated', $category, $old, $payload);

                return $category->fresh();
            }

            $created = ServiceCategory::query()->create($payload);
            AuditLogger::log('catalog.category.created', $created, null, $payload);

            return $created;
        });
    }
}
