@extends('layouts.app')

@section('title', "{$vendor->company_name} — Temu Acara ERP")
@section('breadcrumb', "Vendors / {$vendor->company_name}")

@section('content')
<div class="bg-white border border-zinc-200 rounded-md p-5">
    <h1 class="text-lg font-semibold text-zinc-900">{{ $vendor->company_name }}</h1>
    <p class="text-xs text-zinc-500">{{ $vendor->category }} · PIC: {{ $vendor->contact_name }} ({{ $vendor->phone }})</p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
    <div class="bg-white border border-zinc-200 rounded-md p-4">
        <h2 class="text-sm font-semibold text-zinc-900 mb-3">Layanan Vendor</h2>
        <div class="space-y-2 mb-4">
            @forelse ($vendor->services as $svc)
                <div class="p-3 border border-zinc-200 rounded flex justify-between items-center text-sm">
                    <div>
                        <p class="font-medium text-zinc-900">{{ $svc->service_name }}</p>
                        <p class="text-xs text-zinc-500">Per {{ $svc->unit }}</p>
                    </div>
                    <span class="font-mono text-zinc-900">{{ \App\Shared\Support\Money::formatIdr($svc->base_rate) }}</span>
                </div>
            @empty
                <p class="text-xs text-zinc-500">Belum ada layanan terdaftar.</p>
            @endforelse
        </div>

        @can('manage', \App\Modules\Vendors\Models\Vendor::class)
            <form method="POST" action="{{ route('vendors.services.store', $vendor) }}" class="pt-3 border-t border-zinc-200 space-y-2">
                @csrf
                <input type="text" name="service_name" placeholder="Nama layanan" required class="w-full px-3 py-1.5 text-sm border border-zinc-300 rounded-md">
                <div class="grid grid-cols-2 gap-2">
                    <input type="text" name="unit" placeholder="Unit" required class="px-3 py-1.5 text-sm border border-zinc-300 rounded-md">
                    <input type="number" name="base_rate" placeholder="Tarif dasar (IDR)" required class="px-3 py-1.5 text-sm border border-zinc-300 rounded-md font-mono">
                </div>
                <button type="submit" class="px-3 py-1.5 bg-[#0F766E] text-white text-xs font-medium rounded-md">Tambah Layanan</button>
            </form>
        @endcan
    </div>

    <div class="bg-white border border-zinc-200 rounded-md p-4">
        <h2 class="text-sm font-semibold text-zinc-900 mb-3">Penugasan Proyek</h2>
        <div class="space-y-2">
            @forelse ($vendor->tasks as $task)
                <div class="p-3 border border-zinc-200 rounded text-sm flex justify-between items-center">
                    <div>
                        <p class="font-medium text-zinc-900">{{ $task->title }}</p>
                        <p class="text-xs text-zinc-500">{{ $task->project->name }}</p>
                    </div>
                    <span class="px-2 py-0.5 text-xs border rounded {{ $task->status->badgeColor() }}">{{ $task->status->label() }}</span>
                </div>
            @empty
                <p class="text-xs text-zinc-500">Belum ada penugasan.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
