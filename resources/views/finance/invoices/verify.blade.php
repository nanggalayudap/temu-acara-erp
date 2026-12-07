@extends('layouts.guest')

@section('title', "Verifikasi {$invoice->invoice_number} — Temu Acara")

@section('content')
<div class="space-y-4">
    <div class="p-3 rounded-md bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs">
        Dokumen Terverifikasi — Tautan tanda tangan digital valid untuk invoice resmi Temu Acara.
    </div>

    <div class="space-y-2 text-sm">
        <div class="flex justify-between py-1.5 border-b border-zinc-100">
            <span class="text-zinc-500">Nomor Invoice</span>
            <span class="font-mono font-semibold text-zinc-900">{{ $invoice->invoice_number }}</span>
        </div>
        <div class="flex justify-between py-1.5 border-b border-zinc-100">
            <span class="text-zinc-500">Status</span>
            <span class="px-2 py-0.5 text-xs border rounded {{ $invoice->status->badgeColor() }}">{{ $invoice->status->label() }}</span>
        </div>
        <div class="flex justify-between py-1.5 border-b border-zinc-100">
            <span class="text-zinc-500">Ref. Perjanjian</span>
            <span class="font-mono text-zinc-900">{{ $invoice->agreement->agreement_number }}</span>
        </div>
        <div class="flex justify-between py-1.5 border-b border-zinc-100">
            <span class="text-zinc-500">Pelanggan</span>
            <span class="text-zinc-900">{{ $invoice->customer->name }}</span>
        </div>
        <div class="flex justify-between py-1.5 border-b border-zinc-100">
            <span class="text-zinc-500">Total Tagihan</span>
            <span class="font-mono font-semibold text-zinc-900">{{ \App\Shared\Support\Money::formatIdr($invoice->total_amount) }}</span>
        </div>
        <div class="flex justify-between py-1.5 border-b border-zinc-100">
            <span class="text-zinc-500">Sisa Tagihan</span>
            <span class="font-mono font-semibold text-[#0F766E]">{{ \App\Shared\Support\Money::formatIdr($invoice->balance_due) }}</span>
        </div>
        <div class="flex justify-between py-1.5">
            <span class="text-zinc-500">Jatuh Tempo</span>
            <span class="font-mono text-zinc-900">{{ $invoice->due_date->format('d M Y') }}</span>
        </div>
    </div>
</div>
@endsection
