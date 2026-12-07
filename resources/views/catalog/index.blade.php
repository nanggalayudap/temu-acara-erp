@extends('layouts.app')

@section('title', 'Katalog Layanan — Temu Acara ERP')
@section('breadcrumb', 'Katalog Layanan')

@section('content')
<div class="flex items-center justify-between">
    <div>
        <h1 class="text-lg font-semibold text-zinc-900">Katalog Paket & Item Layanan</h1>
        <p class="text-xs text-zinc-500">Perubahan harga katalog tidak memengaruhi snapshot quotation maupun perjanjian lama.</p>
    </div>
    @if (auth()->user()->isCustomer() || auth()->user()->hasAnyRole(['super_admin', 'admin_sales']))
        <a href="{{ route('orders.create') }}" class="px-3.5 py-2 bg-[#0F766E] hover:bg-teal-800 text-white text-xs font-medium rounded-md">
            Buat Order dari Katalog
        </a>
    @endif
</div>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
    @foreach ($packages as $package)
        <div class="bg-white border border-zinc-200 rounded-md p-4 flex flex-col justify-between">
            <div>
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p class="text-[11px] uppercase tracking-wider text-zinc-500">{{ $package->category->name }}</p>
                        <h2 class="text-sm font-semibold text-zinc-900 mt-0.5">{{ $package->name }}</h2>
                    </div>
                    <span class="px-2 py-0.5 text-[11px] border rounded {{ $package->is_available ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-zinc-100 text-zinc-600 border-zinc-200' }}">
                        {{ $package->is_available ? 'Tersedia' : 'Nonaktif' }}
                    </span>
                </div>
                <p class="mt-2 text-lg font-semibold font-mono tabular-nums text-[#0F766E]">{{ \App\Shared\Support\Money::formatIdr($package->base_price) }}</p>
                @if ($package->capacity_min || $package->capacity_max)
                    <p class="text-xs text-zinc-500 font-mono">Kapasitas: {{ $package->capacity_min ?? 0 }} - {{ $package->capacity_max ?? '∞' }} tamu</p>
                @endif
                <p class="mt-2 text-xs text-zinc-600">{{ $package->description }}</p>

                @if ($package->packageItems->isNotEmpty())
                    <ul class="mt-3 pt-3 border-t border-zinc-100 space-y-1 text-xs text-zinc-600">
                        @foreach ($package->packageItems as $pi)
                            <li class="flex justify-between">
                                <span>{{ $pi->serviceItem->name }}</span>
                                <span class="font-mono">{{ $pi->quantity }} {{ $pi->serviceItem->unit }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <div class="mt-4 pt-3 border-t border-zinc-200 flex items-center justify-between gap-2">
                <a href="{{ route('orders.create', ['package_id' => $package->id]) }}" class="text-xs font-medium text-[#0F766E] hover:underline">
                    Pesan Paket Ini
                </a>
                @if ($canManage)
                    <form method="POST" action="{{ route('catalog.packages.toggle', $package) }}">
                        @csrf
                        <button type="submit" class="text-xs text-zinc-600 hover:underline">
                            {{ $package->is_available ? 'Nonaktifkan' : 'Aktifkan' }}
                        </button>
                    </form>
                @endif
            </div>
        </div>
    @endforeach
</div>
<div>{{ $packages->links() }}</div>

@if ($canManage)
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 pt-4 border-t border-zinc-200">
        <div class="bg-white border border-zinc-200 rounded-md p-4">
            <h3 class="text-sm font-semibold text-zinc-900 mb-3">Tambah Kategori</h3>
            <form method="POST" action="{{ route('catalog.categories.store') }}" class="space-y-3">
                @csrf
                <input type="text" name="name" placeholder="Nama kategori" required class="w-full px-3 py-1.5 text-sm border border-zinc-300 rounded-md">
                <textarea name="description" rows="2" placeholder="Deskripsi" class="w-full px-3 py-1.5 text-sm border border-zinc-300 rounded-md"></textarea>
                <button type="submit" class="px-3 py-1.5 bg-[#0F766E] text-white text-xs font-medium rounded-md">Simpan Kategori</button>
            </form>
        </div>

        <div class="bg-white border border-zinc-200 rounded-md p-4">
            <h3 class="text-sm font-semibold text-zinc-900 mb-3">Tambah Item Layanan</h3>
            <form method="POST" action="{{ route('catalog.items.store') }}" class="space-y-2.5">
                @csrf
                <select name="category_id" required class="w-full px-3 py-1.5 text-sm border border-zinc-300 rounded-md bg-white">
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                    @endforeach
                </select>
                <div class="grid grid-cols-2 gap-2">
                    <input type="text" name="sku" placeholder="SKU" required class="px-3 py-1.5 text-sm border border-zinc-300 rounded-md font-mono">
                    <input type="text" name="unit" placeholder="Unit (paket/pax)" required class="px-3 py-1.5 text-sm border border-zinc-300 rounded-md">
                </div>
                <input type="text" name="name" placeholder="Nama item layanan" required class="w-full px-3 py-1.5 text-sm border border-zinc-300 rounded-md">
                <div class="grid grid-cols-2 gap-2">
                    <input type="number" name="unit_price" placeholder="Harga jual" required class="px-3 py-1.5 text-sm border border-zinc-300 rounded-md font-mono">
                    <input type="number" name="cost_price" placeholder="Modal internal" class="px-3 py-1.5 text-sm border border-zinc-300 rounded-md font-mono">
                </div>
                <button type="submit" class="px-3 py-1.5 bg-[#0F766E] text-white text-xs font-medium rounded-md">Simpan Item</button>
            </form>
        </div>

        <div class="bg-white border border-zinc-200 rounded-md p-4">
            <h3 class="text-sm font-semibold text-zinc-900 mb-3">Tambah Paket Layanan</h3>
            <form method="POST" action="{{ route('catalog.packages.store') }}" class="space-y-2.5">
                @csrf
                <select name="category_id" required class="w-full px-3 py-1.5 text-sm border border-zinc-300 rounded-md bg-white">
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                    @endforeach
                </select>
                <input type="text" name="name" placeholder="Nama paket" required class="w-full px-3 py-1.5 text-sm border border-zinc-300 rounded-md">
                <input type="number" name="base_price" placeholder="Harga dasar paket" required class="w-full px-3 py-1.5 text-sm border border-zinc-300 rounded-md font-mono">
                <textarea name="description" rows="2" placeholder="Deskripsi paket" class="w-full px-3 py-1.5 text-sm border border-zinc-300 rounded-md"></textarea>
                <button type="submit" class="px-3 py-1.5 bg-[#0F766E] text-white text-xs font-medium rounded-md">Simpan Paket</button>
            </form>
        </div>
    </div>
@endif
@endsection
