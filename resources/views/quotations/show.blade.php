@extends('layouts.app')

@section('title', "{$quotation->quotation_number} v{$quotation->version} — Temu Acara ERP")
@section('breadcrumb', "Quotations / {$quotation->quotation_number} (v{$quotation->version})")

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <div>
        <div class="flex items-center gap-2.5">
            <h1 class="text-lg font-semibold font-mono text-zinc-900">{{ $quotation->quotation_number }} v{{ $quotation->version }}</h1>
            <span class="px-2 py-0.5 text-xs border rounded {{ $quotation->status->badgeColor() }}">{{ $quotation->status->label() }}</span>
        </div>
        <p class="text-xs text-zinc-500 mt-0.5">Order <a href="{{ route('orders.show', $quotation->order) }}" class="font-mono text-[#0F766E] hover:underline">{{ $quotation->order->order_number }}</a> · {{ $quotation->order->event_name }}</p>
    </div>

    <div class="flex flex-wrap items-center gap-2">
        @if ($quotation->requires_manager_approval && !$quotation->approved_by)
            @can('approve', $quotation)
                <form method="POST" action="{{ route('quotations.approve', $quotation) }}">
                    @csrf
                    <button type="submit" class="px-3.5 py-2 bg-amber-600 hover:bg-amber-700 text-white text-xs font-medium rounded-md">
                        Approve Quotation (Manager)
                    </button>
                </form>
            @endcan
        @endif

        @if ($quotation->status === \App\Shared\Enums\QuotationStatus::Draft)
            @can('send', $quotation)
                <form method="POST" action="{{ route('quotations.send', $quotation) }}">
                    @csrf
                    <button type="submit" class="px-3.5 py-2 bg-[#0F766E] hover:bg-teal-800 text-white text-xs font-medium rounded-md">
                        Kirim ke Pelanggan
                    </button>
                </form>
            @endcan
        @endif

        @if ($quotation->status === \App\Shared\Enums\QuotationStatus::RevisionRequested)
            @can('create', \App\Modules\Quotations\Models\Quotation::class)
                <a href="{{ route('quotations.create', $quotation->order) }}" class="px-3.5 py-2 bg-[#0F766E] hover:bg-teal-800 text-white text-xs font-medium rounded-md">
                    + Buat Versi Baru
                </a>
            @endcan
        @endif

        @if ($quotation->agreement)
            <a href="{{ route('agreements.show', $quotation->agreement) }}" class="px-3.5 py-2 border border-[#0F766E] text-[#0F766E] text-xs font-medium rounded-md hover:bg-teal-50">
                Buka Perjanjian {{ $quotation->agreement->agreement_number }}
            </a>
        @endif
    </div>
</div>

@if ($quotation->requires_manager_approval && !$quotation->approved_by)
    <div class="p-3 rounded-md bg-amber-50 border border-amber-200 text-amber-800 text-xs">
        Quotation ini memerlukan approval Operations Manager karena diskon khusus (&gt;10%) atau nilai total di atas batas otorisasi standar.
    </div>
@endif

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <div class="lg:col-span-2 space-y-5">
        <div class="bg-white border border-zinc-200 rounded-md overflow-hidden">
            <div class="px-4 py-3 border-b border-zinc-200">
                <h2 class="text-sm font-semibold text-zinc-900">Rincian Penawaran (Snapshot)</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-zinc-50 border-b border-zinc-200 text-xs text-zinc-500">
                        <tr>
                            <th class="px-4 py-2.5">Item Layanan</th>
                            <th class="px-4 py-2.5">Unit</th>
                            <th class="px-4 py-2.5 text-right">Qty</th>
                            <th class="px-4 py-2.5 text-right">Harga Satuan</th>
                            <th class="px-4 py-2.5 text-right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200">
                        @foreach ($quotation->items as $item)
                            <tr>
                                <td class="px-4 py-2.5">
                                    <p class="font-medium text-zinc-900">{{ $item->item_name }}</p>
                                    @if ($item->description)
                                        <p class="text-xs text-zinc-500">{{ $item->description }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-2.5 text-zinc-600">{{ $item->unit }}</td>
                                <td class="px-4 py-2.5 font-mono tabular-nums text-right">{{ $item->quantity }}</td>
                                <td class="px-4 py-2.5 font-mono tabular-nums text-right">{{ \App\Shared\Support\Money::formatIdr($item->unit_price) }}</td>
                                <td class="px-4 py-2.5 font-mono tabular-nums text-right font-medium">{{ \App\Shared\Support\Money::formatIdr($item->subtotal) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-zinc-50 border-t border-zinc-200 text-xs">
                        <tr><td colspan="4" class="px-4 py-2 text-right text-zinc-600">Subtotal</td><td class="px-4 py-2 text-right font-mono tabular-nums">{{ \App\Shared\Support\Money::formatIdr($quotation->subtotal) }}</td></tr>
                        <tr><td colspan="4" class="px-4 py-2 text-right text-zinc-600">Diskon {{ $quotation->discount_reason ? "({$quotation->discount_reason})" : '' }}</td><td class="px-4 py-2 text-right font-mono tabular-nums text-rose-600">- {{ \App\Shared\Support\Money::formatIdr($quotation->discount_amount) }}</td></tr>
                        <tr><td colspan="4" class="px-4 py-2 text-right text-zinc-600">PPN ({{ $quotation->tax_rate }}%)</td><td class="px-4 py-2 text-right font-mono tabular-nums">{{ \App\Shared\Support\Money::formatIdr($quotation->tax_amount) }}</td></tr>
                        <tr class="text-sm font-semibold text-zinc-900"><td colspan="4" class="px-4 py-3 text-right">Total Akhir</td><td class="px-4 py-3 text-right font-mono tabular-nums text-[#0F766E]">{{ \App\Shared\Support\Money::formatIdr($quotation->total_amount) }}</td></tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <!-- Comments -->
        <div class="bg-white border border-zinc-200 rounded-md p-4">
            <h2 class="text-sm font-semibold text-zinc-900 mb-3">Catatan & Negosiasi</h2>
            <div class="space-y-3 mb-4">
                @forelse ($quotation->comments as $comment)
                    <div class="p-3 rounded border {{ $comment->is_internal ? 'bg-amber-50/50 border-amber-200' : 'bg-zinc-50 border-zinc-200' }}">
                        <div class="flex items-center justify-between text-xs text-zinc-500 mb-1">
                            <span class="font-medium text-zinc-800">{{ $comment->user->name }} @if($comment->is_internal) (Internal) @endif</span>
                            <span class="font-mono">{{ $comment->created_at->format('d M Y H:i') }}</span>
                        </div>
                        <p class="text-sm text-zinc-800">{{ $comment->comment }}</p>
                    </div>
                @empty
                    <p class="text-xs text-zinc-500">Belum ada komentar negosiasi.</p>
                @endforelse
            </div>
            <form method="POST" action="{{ route('quotations.comments.store', $quotation) }}" class="space-y-2">
                @csrf
                <textarea name="comment" rows="2" required placeholder="Tulis pesan negosiasi atau klarifikasi..." class="w-full px-3 py-2 text-sm border border-zinc-300 rounded-md"></textarea>
                <div class="flex items-center justify-between">
                    @if (!auth()->user()->isCustomer())
                        <label class="flex items-center gap-1.5 text-xs text-zinc-600">
                            <input type="checkbox" name="is_internal" value="1" class="rounded border-zinc-300">
                            Catatan internal (sembunyikan dari pelanggan)
                        </label>
                    @else
                        <span></span>
                    @endif
                    <button type="submit" class="px-3 py-1.5 bg-zinc-900 text-white text-xs font-medium rounded-md">Kirim Komentar</button>
                </div>
            </form>
        </div>
    </div>

    <div class="space-y-5">
        @if ($quotation->status === \App\Shared\Enums\QuotationStatus::Sent)
            @can('respond', $quotation)
                <div class="bg-white border border-zinc-200 rounded-md p-4 space-y-4">
                    <h2 class="text-sm font-semibold text-zinc-900">Keputusan Pelanggan</h2>

                    <form method="POST" action="{{ route('quotations.respond', $quotation) }}">
                        @csrf
                        <input type="hidden" name="decision" value="accept">
                        <button type="submit" class="w-full py-2 px-4 bg-[#0F766E] hover:bg-teal-800 text-white text-sm font-medium rounded-md">
                            Setujui & Buat Perjanjian
                        </button>
                    </form>

                    <form method="POST" action="{{ route('quotations.respond', $quotation) }}" class="space-y-2 pt-3 border-t border-zinc-200">
                        @csrf
                        <input type="hidden" name="decision" value="request_revision">
                        <textarea name="reason" rows="2" required placeholder="Jelaskan revisi yang diinginkan..." class="w-full px-3 py-1.5 text-sm border border-zinc-300 rounded-md"></textarea>
                        <button type="submit" class="w-full py-2 px-4 border border-amber-300 bg-amber-50 text-amber-800 text-xs font-medium rounded-md hover:bg-amber-100">
                            Minta Revisi
                        </button>
                    </form>

                    <form method="POST" action="{{ route('quotations.respond', $quotation) }}" class="pt-2 border-t border-zinc-200">
                        @csrf
                        <input type="hidden" name="decision" value="reject">
                        <button type="submit" class="w-full py-2 px-4 border border-rose-300 text-rose-700 text-xs font-medium rounded-md hover:bg-rose-50">
                            Tolak Penawaran
                        </button>
                    </form>
                </div>
            @endcan
        @endif

        <div class="bg-white border border-zinc-200 rounded-md p-4 text-xs space-y-2">
            <h2 class="text-sm font-semibold text-zinc-900">Metadata Dokumen</h2>
            <p class="text-zinc-600">Dibuat oleh: <span class="text-zinc-900">{{ $quotation->creator->name }}</span></p>
            <p class="text-zinc-600">Berlaku hingga: <span class="font-mono text-zinc-900">{{ $quotation->valid_until?->format('d M Y') ?? '-' }}</span></p>
            @if ($quotation->approver)
                <p class="text-zinc-600">Disetujui Manager: <span class="text-zinc-900">{{ $quotation->approver->name }}</span></p>
            @endif
        </div>
    </div>
</div>
@endsection
