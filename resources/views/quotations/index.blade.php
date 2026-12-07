@extends('layouts.app')

@section('title', 'Quotations — Temu Acara ERP')
@section('breadcrumb', 'Quotations')

@section('content')
<div>
    <h1 class="text-lg font-semibold text-zinc-900">Daftar Quotation</h1>
    <p class="text-xs text-zinc-500">Penawaran berversi dengan negosiasi dan persetujuan Operations Manager.</p>
</div>

<div class="bg-white border border-zinc-200 rounded-md overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-zinc-50 border-b border-zinc-200 text-xs text-zinc-500">
                <tr>
                    <th class="px-4 py-2.5">Nomor & Versi</th>
                    <th class="px-4 py-2.5">Order / Acara</th>
                    <th class="px-4 py-2.5">Pelanggan</th>
                    <th class="px-4 py-2.5 text-right">Total</th>
                    <th class="px-4 py-2.5">Approval</th>
                    <th class="px-4 py-2.5">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200">
                @forelse ($quotations as $qt)
                    <tr class="hover:bg-zinc-50">
                        <td class="px-4 py-2.5 font-mono text-xs">
                            <a href="{{ route('quotations.show', $qt) }}" class="text-[#0F766E] font-medium hover:underline">
                                {{ $qt->quotation_number }} (v{{ $qt->version }})
                            </a>
                        </td>
                        <td class="px-4 py-2.5">
                            <p class="font-medium text-zinc-900">{{ $qt->order->event_name }}</p>
                            <p class="text-xs font-mono text-zinc-500">{{ $qt->order->order_number }}</p>
                        </td>
                        <td class="px-4 py-2.5 text-zinc-700">{{ $qt->order->customer->name }}</td>
                        <td class="px-4 py-2.5 font-mono tabular-nums text-right text-zinc-900">{{ \App\Shared\Support\Money::formatIdr($qt->total_amount) }}</td>
                        <td class="px-4 py-2.5 text-xs">
                            @if ($qt->requires_manager_approval)
                                <span class="px-2 py-0.5 border rounded {{ $qt->approved_by ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-amber-50 text-amber-700 border-amber-200' }}">
                                    {{ $qt->approved_by ? 'Approved' : 'Butuh Manager' }}
                                </span>
                            @else
                                <span class="text-zinc-400">Standar</span>
                            @endif
                        </td>
                        <td class="px-4 py-2.5">
                            <span class="px-2 py-0.5 text-xs border rounded {{ $qt->status->badgeColor() }}">{{ $qt->status->label() }}</span>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-xs text-zinc-500">Belum ada quotation.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-4 py-3 border-t border-zinc-200">{{ $quotations->links() }}</div>
</div>
@endsection
