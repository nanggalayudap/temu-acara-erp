@extends('layouts.app')

@section('title', 'Finance & Invoices — Temu Acara ERP')
@section('breadcrumb', 'Finance / Invoices')

@section('content')
<div>
    <h1 class="text-lg font-semibold text-zinc-900">Tagihan & Pembayaran</h1>
    <p class="text-xs text-zinc-500">Invoice yang sudah diterbitkan bersifat final; pembatalan dilakukan melalui prosedur void.</p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <div class="lg:col-span-2 bg-white border border-zinc-200 rounded-md overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-zinc-50 border-b border-zinc-200 text-xs text-zinc-500">
                    <tr>
                        <th class="px-4 py-2.5">Nomor Invoice</th>
                        <th class="px-4 py-2.5">Termin</th>
                        <th class="px-4 py-2.5">Jatuh Tempo</th>
                        <th class="px-4 py-2.5 text-right">Total</th>
                        <th class="px-4 py-2.5 text-right">Sisa</th>
                        <th class="px-4 py-2.5">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200">
                    @forelse ($invoices as $inv)
                        <tr class="hover:bg-zinc-50">
                            <td class="px-4 py-2.5 font-mono text-xs">
                                <a href="{{ route('invoices.show', $inv) }}" class="text-[#0F766E] font-medium hover:underline">{{ $inv->invoice_number }}</a>
                                <p class="text-[11px] font-sans text-zinc-500">{{ $inv->customer->name }}</p>
                            </td>
                            <td class="px-4 py-2.5 text-xs text-zinc-700">{{ $inv->type->label() }}</td>
                            <td class="px-4 py-2.5 font-mono text-xs text-zinc-600">{{ $inv->due_date->format('d M Y') }}</td>
                            <td class="px-4 py-2.5 font-mono tabular-nums text-right">{{ \App\Shared\Support\Money::formatIdr($inv->total_amount) }}</td>
                            <td class="px-4 py-2.5 font-mono tabular-nums text-right font-medium">{{ \App\Shared\Support\Money::formatIdr($inv->balance_due) }}</td>
                            <td class="px-4 py-2.5"><span class="px-2 py-0.5 text-xs border rounded {{ $inv->status->badgeColor() }}">{{ $inv->status->label() }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-8 text-center text-xs text-zinc-500">Belum ada invoice.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-zinc-200">{{ $invoices->links() }}</div>
    </div>

    @can('manage', \App\Modules\Finance\Models\Invoice::class)
        <div class="bg-white border border-zinc-200 rounded-md p-4 h-fit">
            <h2 class="text-sm font-semibold text-zinc-900 mb-3">Terbitkan Invoice Baru</h2>
            <form method="POST" action="{{ route('invoices.store') }}" class="space-y-2.5">
                @csrf
                <select name="agreement_id" required class="w-full px-3 py-1.5 text-sm border border-zinc-300 rounded-md bg-white">
                    <option value="">-- Pilih Perjanjian --</option>
                    @foreach ($agreements as $agr)
                        <option value="{{ $agr->id }}">{{ $agr->agreement_number }} — {{ $agr->order->event_name }}</option>
                    @endforeach
                </select>
                <select name="type" required class="w-full px-3 py-1.5 text-sm border border-zinc-300 rounded-md bg-white">
                    @foreach ($invoiceTypes as $tp)
                        <option value="{{ $tp->value }}">{{ $tp->label() }}</option>
                    @endforeach
                </select>
                <input type="number" name="subtotal" placeholder="Subtotal (IDR)" required min="1" class="w-full px-3 py-1.5 text-sm border border-zinc-300 rounded-md font-mono">
                <input type="number" name="tax_amount" placeholder="Pajak (IDR, opsional)" min="0" class="w-full px-3 py-1.5 text-sm border border-zinc-300 rounded-md font-mono">
                <input type="date" name="due_date" value="{{ now()->addDays(7)->toDateString() }}" required class="w-full px-3 py-1.5 text-sm border border-zinc-300 rounded-md font-mono">
                <label class="flex items-center gap-1.5 text-xs text-zinc-600">
                    <input type="checkbox" name="issue_immediately" value="1" class="rounded border-zinc-300">
                    Terbitkan langsung (Issued)
                </label>
                <button type="submit" class="w-full py-2 bg-[#0F766E] text-white text-xs font-medium rounded-md">Simpan Invoice</button>
            </form>
        </div>
    @endcan
</div>
@endsection
