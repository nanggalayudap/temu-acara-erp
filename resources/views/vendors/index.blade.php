@extends('layouts.app')

@section('title', 'Vendors — Temu Acara ERP')
@section('breadcrumb', 'Vendors')

@section('content')
<div>
    <h1 class="text-lg font-semibold text-zinc-900">Manajemen Vendor</h1>
    <p class="text-xs text-zinc-500">Profil mitra vendor, layanan yang disediakan, dan penugasan proyek.</p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <div class="lg:col-span-2 bg-white border border-zinc-200 rounded-md overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-zinc-50 border-b border-zinc-200 text-xs text-zinc-500">
                    <tr>
                        <th class="px-4 py-2.5">Perusahaan</th>
                        <th class="px-4 py-2.5">Kategori</th>
                        <th class="px-4 py-2.5">Kontak</th>
                        <th class="px-4 py-2.5">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200">
                    @forelse ($vendors as $vendor)
                        <tr class="hover:bg-zinc-50">
                            <td class="px-4 py-2.5 font-medium">
                                <a href="{{ route('vendors.show', $vendor) }}" class="text-[#0F766E] hover:underline">{{ $vendor->company_name }}</a>
                            </td>
                            <td class="px-4 py-2.5 text-zinc-600">{{ $vendor->category }}</td>
                            <td class="px-4 py-2.5 text-xs text-zinc-600">{{ $vendor->contact_name }} · <span class="font-mono">{{ $vendor->phone }}</span></td>
                            <td class="px-4 py-2.5">
                                <span class="px-2 py-0.5 text-xs border rounded {{ $vendor->is_active ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-zinc-100 text-zinc-600 border-zinc-200' }}">
                                    {{ $vendor->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-8 text-center text-xs text-zinc-500">Belum ada data vendor.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-zinc-200">{{ $vendors->links() }}</div>
    </div>

    @can('manage', \App\Modules\Vendors\Models\Vendor::class)
        <div class="bg-white border border-zinc-200 rounded-md p-4 h-fit">
            <h2 class="text-sm font-semibold text-zinc-900 mb-3">Tambah Vendor</h2>
            <form method="POST" action="{{ route('vendors.store') }}" class="space-y-2.5">
                @csrf
                <select name="user_id" class="w-full px-3 py-1.5 text-sm border border-zinc-300 rounded-md bg-white">
                    <option value="">-- Akun Login Vendor (Opsional) --</option>
                    @foreach ($vendorUsers as $vu)
                        <option value="{{ $vu->id }}">{{ $vu->name }} ({{ $vu->email }})</option>
                    @endforeach
                </select>
                <input type="text" name="company_name" placeholder="Nama perusahaan / vendor" required class="w-full px-3 py-1.5 text-sm border border-zinc-300 rounded-md">
                <input type="text" name="category" placeholder="Kategori (Sound, Catering, Dekorasi...)" required class="w-full px-3 py-1.5 text-sm border border-zinc-300 rounded-md">
                <input type="text" name="contact_name" placeholder="Nama PIC" required class="w-full px-3 py-1.5 text-sm border border-zinc-300 rounded-md">
                <input type="email" name="email" placeholder="Email vendor" required class="w-full px-3 py-1.5 text-sm border border-zinc-300 rounded-md">
                <input type="text" name="phone" placeholder="Telepon" required class="w-full px-3 py-1.5 text-sm border border-zinc-300 rounded-md">
                <button type="submit" class="w-full py-2 bg-[#0F766E] text-white text-xs font-medium rounded-md">Simpan Vendor</button>
            </form>
        </div>
    @endcan
</div>
@endsection
