<?php

namespace App\Modules\Catalog\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Actions\SaveServiceCategoryAction;
use App\Modules\Catalog\Actions\SaveServiceItemAction;
use App\Modules\Catalog\Actions\SaveServicePackageAction;
use App\Modules\Catalog\Models\ServiceCategory;
use App\Modules\Catalog\Models\ServiceItem;
use App\Modules\Catalog\Models\ServicePackage;
use App\Shared\Enums\UserRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function index(Request $request): View
    {
        $categories = ServiceCategory::query()->orderBy('sort_order')->orderBy('name')->get();
        $packages = ServicePackage::query()
            ->with(['category', 'packageItems.serviceItem'])
            ->when($request->user()->isCustomer(), fn ($q) => $q->where('is_available', true))
            ->orderBy('name')
            ->paginate(12);

        $items = ServiceItem::query()
            ->with('category')
            ->when($request->user()->isCustomer(), fn ($q) => $q->where('is_active', true))
            ->orderBy('name')
            ->get();

        $canManage = $request->user()->hasAnyRole([
            UserRole::SuperAdmin->value,
            UserRole::AdminSales->value,
            UserRole::OperationsManager->value,
        ]);

        return view('catalog.index', [
            'categories' => $categories,
            'packages' => $packages,
            'items' => $items,
            'canManage' => $canManage,
        ]);
    }

    public function storeCategory(Request $request, SaveServiceCategoryAction $action): RedirectResponse
    {
        $this->authorizeCatalogManage($request);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $action->execute([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', 'Kategori layanan berhasil disimpan.');
    }

    public function storeItem(Request $request, SaveServiceItemAction $action): RedirectResponse
    {
        $this->authorizeCatalogManage($request);

        $data = $request->validate([
            'category_id' => ['required', 'uuid', 'exists:service_categories,id'],
            'sku' => ['required', 'string', 'max:60', 'unique:service_items,sku'],
            'name' => ['required', 'string', 'max:160'],
            'unit' => ['required', 'string', 'max:40'],
            'unit_price' => ['required', 'numeric', 'min:0'],
            'cost_price' => ['nullable', 'numeric', 'min:0'],
            'description' => ['nullable', 'string'],
        ]);

        $action->execute($data);

        return back()->with('success', 'Item layanan berhasil ditambahkan.');
    }

    public function storePackage(Request $request, SaveServicePackageAction $action): RedirectResponse
    {
        $this->authorizeCatalogManage($request);

        $data = $request->validate([
            'category_id' => ['required', 'uuid', 'exists:service_categories,id'],
            'name' => ['required', 'string', 'max:160'],
            'base_price' => ['required', 'numeric', 'min:0'],
            'capacity_min' => ['nullable', 'integer', 'min:1'],
            'capacity_max' => ['nullable', 'integer', 'min:1'],
            'description' => ['nullable', 'string'],
            'items' => ['nullable', 'array'],
            'items.*.service_item_id' => ['required_with:items', 'uuid', 'exists:service_items,id'],
            'items.*.quantity' => ['required_with:items', 'numeric', 'min:0.01'],
        ]);

        $action->execute($data, $data['items'] ?? []);

        return back()->with('success', 'Paket layanan berhasil disimpan.');
    }

    public function togglePackage(Request $request, ServicePackage $package): RedirectResponse
    {
        $this->authorizeCatalogManage($request);

        $package->update(['is_available' => ! $package->is_available]);

        return back()->with('success', "Status ketersediaan paket {$package->name} diperbarui.");
    }

    private function authorizeCatalogManage(Request $request): void
    {
        abort_unless(
            $request->user()->hasAnyRole([
                UserRole::SuperAdmin->value,
                UserRole::AdminSales->value,
                UserRole::OperationsManager->value,
            ]),
            403
        );
    }
}
