@extends('layouts.app')

@section('title', "{$order->order_number} — Temu Acara ERP")
@section('breadcrumb', "Orders / {$order->order_number}")

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <div>
        <div class="flex items-center gap-2.5">
            <h1 class="text-lg font-semibold text-zinc-900">{{ $order->event_name }}</h1>
            <span class="px-2 py-0.5 text-xs border rounded {{ $order->status->badgeColor() }}">{{ $order->status->label() }}</span>
        </div>
        <p class="text-xs font-mono text-zinc-500 mt-0.5">{{ $order->order_number }} · Pelanggan: {{ $order->customer->name }}</p>
    </div>

    @can('create', \App\Modules\Quotations\Models\Quotation::class)
        @if (!in_array($order->status, [\App\Shared\Enums\OrderStatus::Accepted, \App\Shared\Enums\OrderStatus::Rejected, \App\Shared\Enums\OrderStatus::Cancelled]))
            <a href="{{ route('quotations.create', $order) }}" class="px-3.5 py-2 bg-[#0F766E] hover:bg-teal-800 text-white text-xs font-medium rounded-md">
                + Buat Quotation
            </a>
        @endif
    @endcan
</div>

@if ($order->conflict_warning)
    <div class="p-3 rounded-md bg-amber-50 border border-amber-200 text-amber-800 text-xs">
        Peringatan Jadwal: Terdapat order atau proyek lain pada tanggal <span class="font-mono font-medium">{{ $order->event_date->format('d M Y') }}</span>. Pastikan ketersediaan tim dan vendor sebelum menyetujui.
    </div>
@endif

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <div class="lg:col-span-2 space-y-5">
        <div class="bg-white border border-zinc-200 rounded-md p-5">
            <h2 class="text-sm font-semibold text-zinc-900 mb-3">Detail Acara</h2>
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                <div><dt class="text-xs text-zinc-500">Jenis Acara</dt><dd class="text-zinc-900">{{ $order->event_type }}</dd></div>
                <div><dt class="text-xs text-zinc-500">Tanggal</dt><dd class="font-mono text-zinc-900">{{ $order->event_date->format('d M Y') }}</dd></div>
                <div><dt class="text-xs text-zinc-500">Lokasi</dt><dd class="text-zinc-900">{{ $order->location }}</dd></div>
                <div><dt class="text-xs text-zinc-500">Estimasi Peserta</dt><dd class="font-mono text-zinc-900">{{ $order->estimated_guests }} orang</dd></div>
                <div><dt class="text-xs text-zinc-500">Paket Referensi</dt><dd class="text-zinc-900">{{ $order->package?->name ?? 'Kustom' }}</dd></div>
                <div><dt class="text-xs text-zinc-500">Estimasi Anggaran</dt><dd class="font-mono text-zinc-900">{{ $order->budget_estimate ? \App\Shared\Support\Money::formatIdr($order->budget_estimate) : '-' }}</dd></div>
            </dl>
            @if ($order->requirements)
                <div class="mt-4 pt-3 border-t border-zinc-100">
                    <p class="text-xs text-zinc-500 mb-1">Kebutuhan Teknis</p>
                    <p class="text-sm text-zinc-800 whitespace-pre-line">{{ $order->requirements }}</p>
                </div>
            @endif
        </div>

        <!-- Quotations List -->
        <div class="bg-white border border-zinc-200 rounded-md overflow-hidden">
            <div class="px-4 py-3 border-b border-zinc-200 flex items-center justify-between">
                <h2 class="text-sm font-semibold text-zinc-900">Riwayat Versi Quotation</h2>
                @if ($order->agreement)
                    <a href="{{ route('agreements.show', $order->agreement) }}" class="text-xs font-medium text-[#0F766E] hover:underline">
                        Lihat Perjanjian {{ $order->agreement->agreement_number }}
                    </a>
                @endif
            </div>
            <div class="divide-y divide-zinc-200">
                @forelse ($order->quotations as $qt)
                    @if (!auth()->user()->isCustomer() || $qt->status !== \App\Shared\Enums\QuotationStatus::Draft)
                        <a href="{{ route('quotations.show', $qt) }}" class="px-4 py-3 flex items-center justify-between hover:bg-zinc-50">
                            <div>
                                <p class="text-sm font-mono font-medium text-zinc-900">{{ $qt->quotation_number }} <span class="text-zinc-500">v{{ $qt->version }}</span></p>
                                <p class="text-xs text-zinc-500">Dibuat {{ $qt->created_at->format('d M Y H:i') }}</p>
                            </div>
                            <div class="text-right">
                                <p class="text-sm font-mono tabular-nums text-zinc-900">{{ \App\Shared\Support\Money::formatIdr($qt->total_amount) }}</p>
                                <span class="px-2 py-0.5 text-[11px] border rounded {{ $qt->status->badgeColor() }}">{{ $qt->status->label() }}</span>
                            </div>
                        </a>
                    @endif
                @empty
                    <p class="px-4 py-6 text-xs text-zinc-500 text-center">Belum ada quotation.</p>
                @endforelse
            </div>
        </div>

        <!-- Attachments -->
        <div class="bg-white border border-zinc-200 rounded-md p-4">
            <h2 class="text-sm font-semibold text-zinc-900 mb-3">Lampiran Dokumen</h2>
            <div class="space-y-2 mb-3">
                @forelse ($order->attachments as $att)
                    <div class="flex items-center justify-between text-xs py-1.5 border-b border-zinc-100">
                        <span class="text-zinc-800">{{ $att->original_name }} <span class="font-mono text-zinc-400">({{ number_format($att->size_bytes / 1024, 1) }} KB)</span></span>
                        <a href="{{ \Illuminate\Support\Facades\URL::signedRoute('attachments.download', $att) }}" class="text-[#0F766E] hover:underline">Unduh</a>
                    </div>
                @empty
                    <p class="text-xs text-zinc-500">Belum ada lampiran.</p>
                @endforelse
            </div>
            <form method="POST" action="{{ route('orders.attachments.store', $order) }}" enctype="multipart/form-data" class="flex items-center gap-2">
                @csrf
                <input type="file" name="file" required class="text-xs text-zinc-600">
                <button type="submit" class="px-3 py-1.5 bg-zinc-900 text-white text-xs rounded-md">Unggah</button>
            </form>
        </div>
    </div>

    <div class="space-y-5">
        @if ($allowedTransitions !== [])
            <div class="bg-white border border-zinc-200 rounded-md p-4">
                <h2 class="text-sm font-semibold text-zinc-900 mb-3">Transisi Status Order</h2>
                <form method="POST" action="{{ route('orders.status', $order) }}" class="space-y-3">
                    @csrf
                    <select name="target_status" required class="w-full px-3 py-1.5 text-sm border border-zinc-300 rounded-md bg-white">
                        @foreach ($allowedTransitions as $tr)
                            @if ($tr === \App\Shared\Enums\OrderStatus::Cancelled || auth()->user()->can('review', $order))
                                <option value="{{ $tr->value }}">{{ $tr->label() }}</option>
                            @endif
                        @endforeach
                    </select>
                    <textarea name="notes" rows="2" placeholder="Catatan perubahan status..." class="w-full px-3 py-1.5 text-sm border border-zinc-300 rounded-md"></textarea>
                    <button type="submit" class="w-full py-2 bg-[#0F766E] hover:bg-teal-800 text-white text-xs font-medium rounded-md">Perbarui Status</button>
                </form>
            </div>
        @endif

        <div class="bg-white border border-zinc-200 rounded-md p-4">
            <h2 class="text-sm font-semibold text-zinc-900 mb-3">Riwayat Status</h2>
            <div class="space-y-3">
                @foreach ($order->statusHistories as $history)
                    <div class="border-l-2 border-zinc-200 pl-3 text-xs">
                        <p class="font-medium text-zinc-900">{{ $history->to_status->label() }}</p>
                        <p class="text-zinc-500">{{ $history->changedByUser->name }} · <span class="font-mono">{{ $history->created_at->format('d M Y H:i') }}</span></p>
                        @if ($history->notes)
                            <p class="mt-1 text-zinc-600">{{ $history->notes }}</p>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
