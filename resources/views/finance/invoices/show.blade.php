@extends('layouts.app')

@section('title', "{$invoice->invoice_number} — Temu Acara ERP")
@section('breadcrumb', "Finance / Invoices / {$invoice->invoice_number}")

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <div>
        <div class="flex items-center gap-2.5">
            <h1 class="text-lg font-semibold font-mono text-zinc-900">{{ $invoice->invoice_number }}</h1>
            <span class="px-2 py-0.5 text-xs border rounded {{ $invoice->status->badgeColor() }}">{{ $invoice->status->label() }}</span>
        </div>
        <p class="text-xs text-zinc-500 mt-0.5">{{ $invoice->type->label() }} · Perjanjian <a href="{{ route('agreements.show', $invoice->agreement) }}" class="font-mono text-[#0F766E] hover:underline">{{ $invoice->agreement->agreement_number }}</a></p>
    </div>

    <div class="flex items-center gap-2">
        <a href="{{ route('invoices.pdf', $invoice) }}" class="px-3.5 py-2 border border-zinc-300 text-zinc-700 text-xs font-medium rounded-md hover:bg-zinc-50">
            Ekspor PDF
        </a>
        @can('manage', $invoice)
            @if ($invoice->status === \App\Shared\Enums\InvoiceStatus::Draft)
                <form method="POST" action="{{ route('invoices.issue', $invoice) }}">
                    @csrf
                    <button type="submit" class="px-3.5 py-2 bg-[#0F766E] text-white text-xs font-medium rounded-md">Terbitkan Invoice</button>
                </form>
            @endif
        @endcan
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <div class="lg:col-span-2 space-y-5">
        <div class="bg-white border border-zinc-200 rounded-md p-5">
            <dl class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-sm">
                <div><dt class="text-xs text-zinc-500">Total Tagihan</dt><dd class="font-mono font-semibold text-zinc-900">{{ \App\Shared\Support\Money::formatIdr($invoice->total_amount) }}</dd></div>
                <div><dt class="text-xs text-zinc-500">Terbayar</dt><dd class="font-mono text-emerald-700">{{ \App\Shared\Support\Money::formatIdr($invoice->paid_amount) }}</dd></div>
                <div><dt class="text-xs text-zinc-500">Sisa Tagihan</dt><dd class="font-mono font-semibold text-zinc-900">{{ \App\Shared\Support\Money::formatIdr($invoice->balance_due) }}</dd></div>
                <div><dt class="text-xs text-zinc-500">Jatuh Tempo</dt><dd class="font-mono text-zinc-900">{{ $invoice->due_date->format('d M Y') }}</dd></div>
            </dl>
            @if ($invoice->void_reason)
                <div class="mt-4 p-3 rounded bg-zinc-100 border border-zinc-200 text-xs text-zinc-700">
                    <strong>Alasan Void:</strong> {{ $invoice->void_reason }}
                </div>
            @endif
        </div>

        <div class="bg-white border border-zinc-200 rounded-md overflow-hidden">
            <div class="px-4 py-3 border-b border-zinc-200">
                <h2 class="text-sm font-semibold text-zinc-900">Riwayat Pembayaran</h2>
            </div>
            <div class="divide-y divide-zinc-200">
                @forelse ($invoice->payments as $pay)
                    <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <p class="text-sm font-mono font-medium text-zinc-900">{{ $pay->payment_number }} · Ref: {{ $pay->payment_reference }}</p>
                            <p class="text-xs text-zinc-500">{{ $pay->payment_method }} · <span class="font-mono">{{ $pay->payment_date->format('d M Y') }}</span></p>
                        </div>
                        <div class="flex items-center gap-3">
                            <div class="text-right">
                                <p class="text-sm font-mono tabular-nums font-semibold text-zinc-900">{{ \App\Shared\Support\Money::formatIdr($pay->amount) }}</p>
                                <span class="px-2 py-0.5 text-[11px] border rounded {{ $pay->status->badgeColor() }}">{{ $pay->status->label() }}</span>
                            </div>
                            @if ($pay->status === \App\Shared\Enums\PaymentStatus::Pending)
                                @can('verify', $pay)
                                    <form method="POST" action="{{ route('payments.verify', $pay) }}">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1 bg-emerald-600 text-white text-xs rounded">Verifikasi</button>
                                    </form>
                                @endcan
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="px-4 py-6 text-xs text-zinc-500 text-center">Belum ada pembayaran tercatat.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="space-y-5">
        <div class="bg-white border border-zinc-200 rounded-md p-4">
            <h2 class="text-sm font-semibold text-zinc-900 mb-2">QR Verifikasi Invoice</h2>
            <div class="flex items-center gap-4">
                <img src="{{ $qrDataUri }}" alt="QR Verifikasi {{ $invoice->invoice_number }}" class="w-24 h-24 border border-zinc-200 rounded p-1 bg-white">
                <div class="text-xs text-zinc-600 space-y-1.5">
                    <p>Pindai QR untuk memverifikasi keaslian dan status invoice ini.</p>
                    <a href="{{ $verificationUrl }}" target="_blank" class="inline-block text-[#0F766E] font-medium hover:underline">Buka Halaman Verifikasi</a>
                </div>
            </div>
        </div>

        @if (!in_array($invoice->status, [\App\Shared\Enums\InvoiceStatus::Draft, \App\Shared\Enums\InvoiceStatus::Paid, \App\Shared\Enums\InvoiceStatus::Void]))
            @can('recordPayment', $invoice)
                <div class="bg-white border border-zinc-200 rounded-md p-4">
                    <h2 class="text-sm font-semibold text-zinc-900 mb-3">Catat Pembayaran</h2>
                    <form method="POST" action="{{ route('invoices.payments.store', $invoice) }}" class="space-y-2.5">
                        @csrf
                        <input type="text" name="payment_reference" placeholder="Referensi Unik Bank / VA" required class="w-full px-3 py-1.5 text-sm border border-zinc-300 rounded-md font-mono">
                        <input type="number" name="amount" value="{{ (float) $invoice->balance_due }}" min="1" required class="w-full px-3 py-1.5 text-sm border border-zinc-300 rounded-md font-mono">
                        <input type="text" name="payment_method" placeholder="Transfer Bank / Virtual Account" value="Transfer Bank" required class="w-full px-3 py-1.5 text-sm border border-zinc-300 rounded-md">
                        <input type="date" name="payment_date" value="{{ now()->toDateString() }}" required class="w-full px-3 py-1.5 text-sm border border-zinc-300 rounded-md font-mono">
                        <button type="submit" class="w-full py-2 bg-[#0F766E] text-white text-xs font-medium rounded-md">Kirim Bukti Bayar</button>
                    </form>
                </div>
            @endcan
        @endif

        @if ($invoice->status !== \App\Shared\Enums\InvoiceStatus::Void && $invoice->status !== \App\Shared\Enums\InvoiceStatus::Paid)
            @can('manage', $invoice)
                <div class="bg-white border border-zinc-200 rounded-md p-4">
                    <h2 class="text-sm font-semibold text-zinc-900 mb-3">Void Invoice</h2>
                    <form method="POST" action="{{ route('invoices.void', $invoice) }}" class="space-y-2">
                        @csrf
                        <textarea name="void_reason" rows="2" placeholder="Alasan resmi pembatalan / void..." required class="w-full px-3 py-1.5 text-sm border border-zinc-300 rounded-md"></textarea>
                        <button type="submit" class="w-full py-2 border border-rose-300 text-rose-700 text-xs font-medium rounded-md hover:bg-rose-50">Void Invoice</button>
                    </form>
                </div>
            @endcan
        @endif
    </div>
</div>
@endsection
