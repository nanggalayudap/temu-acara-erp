<?php

namespace App\Modules\Vendors\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Vendors\Actions\SaveVendorAction;
use App\Modules\Vendors\Actions\SaveVendorServiceAction;
use App\Modules\Vendors\Models\Vendor;
use App\Shared\Enums\UserRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VendorController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Vendor::class);

        $user = $request->user();

        $vendors = Vendor::query()
            ->with(['services', 'user'])
            ->when($user->isVendor(), fn ($q) => $q->where('user_id', $user->id))
            ->orderBy('company_name')
            ->paginate(15);

        $vendorUsers = User::role(UserRole::Vendor->value)->where('is_active', true)->orderBy('name')->get();

        return view('vendors.index', [
            'vendors' => $vendors,
            'vendorUsers' => $vendorUsers,
        ]);
    }

    public function store(Request $request, SaveVendorAction $action): RedirectResponse
    {
        $this->authorize('manage', Vendor::class);

        $data = $request->validate([
            'user_id' => ['nullable', 'exists:users,id', 'unique:vendors,user_id'],
            'company_name' => ['required', 'string', 'max:180'],
            'contact_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160'],
            'phone' => ['required', 'string', 'max:40'],
            'category' => ['required', 'string', 'max:100'],
            'address' => ['nullable', 'string'],
            'npwp' => ['nullable', 'string', 'max:50'],
        ]);

        $action->execute($data);

        return back()->with('success', 'Vendor berhasil ditambahkan.');
    }

    public function show(Vendor $vendor): View
    {
        $this->authorize('view', $vendor);

        $vendor->load(['services', 'tasks.project']);

        return view('vendors.show', [
            'vendor' => $vendor,
        ]);
    }

    public function storeService(Request $request, Vendor $vendor, SaveVendorServiceAction $action): RedirectResponse
    {
        $this->authorize('manage', Vendor::class);

        $data = $request->validate([
            'service_name' => ['required', 'string', 'max:160'],
            'unit' => ['required', 'string', 'max:40'],
            'base_rate' => ['required', 'numeric', 'min:0'],
            'description' => ['nullable', 'string'],
        ]);

        $action->execute($vendor, $data);

        return back()->with('success', 'Layanan vendor berhasil ditambahkan.');
    }
}
