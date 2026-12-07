@extends('layouts.app')

@section('title', 'Buat Order Baru — Temu Acara ERP')
@section('breadcrumb', 'Orders / Buat Order')

@section('content')
<div class="max-w-2xl bg-white border border-zinc-200 rounded-md p-6">
    <h1 class="text-base font-semibold text-zinc-900 mb-4">Pengajuan Order Acara</h1>

    <form method="POST" action="{{ route('orders.store') }}" class="space-y-4">
        @csrf
        <div>
            <label class="block text-xs font-medium text-zinc-700 mb-1">Paket Layanan (Opsional)</label>
            <select name="package_id" class="w-full px-3 py-2 text-sm border border-zinc-300 rounded-md bg-white">
                <option value="">-- Kustom / Tanpa Paket --</option>
                @foreach ($packages as $pkg)
                    <option value="{{ $pkg->id }}" @selected(old('package_id', $selectedPackageId) === $pkg->id)>
                        {{ $pkg->name }} ({{ \App\Shared\Support\Money::formatIdr($pkg->base_price) }})
                    </option>
                @endforeach
            </select>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label class="block text-xs font-medium text-zinc-700 mb-1">Nama Acara</label>
                <input type="text" name="event_name" value="{{ old('event_name') }}" required class="w-full px-3 py-2 text-sm border border-zinc-300 rounded-md">
            </div>
            <div>
                <label class="block text-xs font-medium text-zinc-700 mb-1">Jenis Acara</label>
                <input type="text" name="event_type" value="{{ old('event_type') }}" placeholder="Corporate Gala, Wedding, Conference..." required class="w-full px-3 py-2 text-sm border border-zinc-300 rounded-md">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div>
                <label class="block text-xs font-medium text-zinc-700 mb-1">Tanggal Acara</label>
                <input type="date" name="event_date" value="{{ old('event_date') }}" required class="w-full px-3 py-2 text-sm border border-zinc-300 rounded-md font-mono">
            </div>
            <div>
                <label class="block text-xs font-medium text-zinc-700 mb-1">Tanggal Selesai</label>
                <input type="date" name="event_end_date" value="{{ old('event_end_date') }}" class="w-full px-3 py-2 text-sm border border-zinc-300 rounded-md font-mono">
            </div>
            <div>
                <label class="block text-xs font-medium text-zinc-700 mb-1">Estimasi Peserta</label>
                <input type="number" name="estimated_guests" value="{{ old('estimated_guests', 100) }}" min="1" required class="w-full px-3 py-2 text-sm border border-zinc-300 rounded-md font-mono">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label class="block text-xs font-medium text-zinc-700 mb-1">Lokasi Acara</label>
                <input type="text" name="location" value="{{ old('location') }}" required class="w-full px-3 py-2 text-sm border border-zinc-300 rounded-md">
            </div>
            <div>
                <label class="block text-xs font-medium text-zinc-700 mb-1">Estimasi Anggaran (IDR)</label>
                <input type="number" name="budget_estimate" value="{{ old('budget_estimate') }}" min="0" class="w-full px-3 py-2 text-sm border border-zinc-300 rounded-md font-mono">
            </div>
        </div>

        <div>
            <label class="block text-xs font-medium text-zinc-700 mb-1">Kebutuhan Teknis & Konsep</label>
            <textarea name="requirements" rows="3" class="w-full px-3 py-2 text-sm border border-zinc-300 rounded-md">{{ old('requirements') }}</textarea>
        </div>

        <div>
            <label class="block text-xs font-medium text-zinc-700 mb-1">Catatan Tambahan</label>
            <textarea name="notes" rows="2" class="w-full px-3 py-2 text-sm border border-zinc-300 rounded-md">{{ old('notes') }}</textarea>
        </div>

        <div class="flex items-center gap-3 pt-2">
            <button type="submit" class="px-4 py-2 bg-[#0F766E] hover:bg-teal-800 text-white text-sm font-medium rounded-md">Kirim Order</button>
            <a href="{{ route('orders.index') }}" class="px-4 py-2 border border-zinc-300 text-sm text-zinc-700 rounded-md hover:bg-zinc-50">Batal</a>
        </div>
    </form>
</div>
@endsection
