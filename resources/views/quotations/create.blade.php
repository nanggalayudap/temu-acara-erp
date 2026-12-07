@extends('layouts.app')

@section('title', "Buat Quotation {$order->order_number} — Temu Acara ERP")
@section('breadcrumb', "Orders / {$order->order_number} / Buat Quotation")

@section('content')
@php
    $initialItems = [];
    if ($order->package && $order->package->packageItems->isNotEmpty()) {
        foreach ($order->package->packageItems as $pi) {
            $initialItems[] = [
                'service_item_id' => $pi->service_item_id,
                'item_name' => $pi->serviceItem->name,
                'unit' => $pi->serviceItem->unit,
                'quantity' => (float) $pi->quantity,
                'unit_price' => (float) ($pi->custom_price ?? $pi->serviceItem->unit_price),
                'cost_price' => (float) $pi->serviceItem->cost_price,
            ];
        }
    }
    if ($initialItems === []) {
        $initialItems[] = ['service_item_id' => '', 'item_name' => '', 'unit' => 'paket', 'quantity' => 1, 'unit_price' => 0, 'cost_price' => 0];
    }
@endphp

<div class="bg-white border border-zinc-200 rounded-md p-6"
     x-data="{
        items: @js($initialItems),
        discount: 0,
        taxRate: 11,
        addItem() {
            this.items.push({ service_item_id: '', item_name: '', unit: 'unit', quantity: 1, unit_price: 0, cost_price: 0 });
        },
        removeItem(idx) {
            if (this.items.length > 1) this.items.splice(idx, 1);
        },
        subtotal() {
            return this.items.reduce((sum, i) => sum + ((parseFloat(i.quantity) || 0) * (parseFloat(i.unit_price) || 0)), 0);
        },
        taxAmount() {
            const after = Math.max(0, this.subtotal() - (parseFloat(this.discount) || 0));
            return after * ((parseFloat(this.taxRate) || 0) / 100);
        },
        grandTotal() {
            const after = Math.max(0, this.subtotal() - (parseFloat(this.discount) || 0));
            return after + this.taxAmount();
        },
        formatIdr(val) {
            return 'Rp ' + Math.round(val).toLocaleString('id-ID');
        }
     }">
    <div class="mb-5">
        <h1 class="text-base font-semibold text-zinc-900">Buat Quotation Versi Baru</h1>
        <p class="text-xs text-zinc-500">Order <span class="font-mono">{{ $order->order_number }}</span> — {{ $order->event_name }} ({{ $order->customer->name }})</p>
    </div>

    <form method="POST" action="{{ route('quotations.store', $order) }}" class="space-y-5">
        @csrf
        <div class="space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-semibold text-zinc-900">Item Layanan (Snapshot)</h2>
                <button type="button" @click="addItem()" class="px-2.5 py-1 text-xs border border-zinc-300 rounded hover:bg-zinc-50">+ Tambah Baris</button>
            </div>

            <template x-for="(item, index) in items" :key="index">
                <div class="grid grid-cols-1 md:grid-cols-12 gap-2 p-3 bg-zinc-50 border border-zinc-200 rounded-md items-end">
                    <div class="md:col-span-4">
                        <label class="block text-[11px] text-zinc-500 mb-1">Nama Item</label>
                        <input type="hidden" :name="`items[${index}][service_item_id]`" x-model="item.service_item_id">
                        <input type="text" :name="`items[${index}][item_name]`" x-model="item.item_name" required class="w-full px-2.5 py-1.5 text-sm border border-zinc-300 rounded bg-white">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-[11px] text-zinc-500 mb-1">Unit</label>
                        <input type="text" :name="`items[${index}][unit]`" x-model="item.unit" required class="w-full px-2.5 py-1.5 text-sm border border-zinc-300 rounded bg-white">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-[11px] text-zinc-500 mb-1">Qty</label>
                        <input type="number" step="0.01" min="0.01" :name="`items[${index}][quantity]`" x-model="item.quantity" required class="w-full px-2.5 py-1.5 text-sm border border-zinc-300 rounded bg-white font-mono">
                    </div>
                    <div class="md:col-span-3">
                        <label class="block text-[11px] text-zinc-500 mb-1">Harga Satuan (IDR)</label>
                        <input type="number" step="1" min="0" :name="`items[${index}][unit_price]`" x-model="item.unit_price" required class="w-full px-2.5 py-1.5 text-sm border border-zinc-300 rounded bg-white font-mono">
                        <input type="hidden" :name="`items[${index}][cost_price]`" x-model="item.cost_price">
                    </div>
                    <div class="md:col-span-1 text-right">
                        <button type="button" @click="removeItem(index)" class="px-2 py-1.5 text-xs text-rose-600 hover:bg-rose-50 rounded">Hapus</button>
                    </div>
                </div>
            </template>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-3 border-t border-zinc-200">
            <div>
                <label class="block text-xs font-medium text-zinc-700 mb-1">Diskon (IDR)</label>
                <input type="number" name="discount_amount" x-model="discount" min="0" class="w-full px-3 py-1.5 text-sm border border-zinc-300 rounded-md font-mono">
            </div>
            <div>
                <label class="block text-xs font-medium text-zinc-700 mb-1">Alasan Diskon</label>
                <input type="text" name="discount_reason" class="w-full px-3 py-1.5 text-sm border border-zinc-300 rounded-md">
            </div>
            <div>
                <label class="block text-xs font-medium text-zinc-700 mb-1">PPN (%)</label>
                <input type="number" step="0.01" name="tax_rate" x-model="taxRate" min="0" max="100" class="w-full px-3 py-1.5 text-sm border border-zinc-300 rounded-md font-mono">
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-medium text-zinc-700 mb-1">Berlaku Hingga</label>
                <input type="date" name="valid_until" value="{{ now()->addDays(14)->toDateString() }}" class="w-full px-3 py-1.5 text-sm border border-zinc-300 rounded-md font-mono">
            </div>
            <div>
                <label class="block text-xs font-medium text-zinc-700 mb-1">Catatan Penawaran</label>
                <input type="text" name="notes" class="w-full px-3 py-1.5 text-sm border border-zinc-300 rounded-md">
            </div>
        </div>

        <div class="p-4 bg-zinc-50 border border-zinc-200 rounded-md flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-sm">
            <div class="space-y-0.5 text-xs text-zinc-600">
                <p>Subtotal: <span class="font-mono text-zinc-900" x-text="formatIdr(subtotal())"></span></p>
                <p>Pajak: <span class="font-mono text-zinc-900" x-text="formatIdr(taxAmount())"></span></p>
            </div>
            <div class="text-right">
                <p class="text-xs text-zinc-500">Estimasi Total</p>
                <p class="text-lg font-semibold font-mono tabular-nums text-[#0F766E]" x-text="formatIdr(grandTotal())"></p>
            </div>
        </div>

        <div class="flex items-center gap-3">
            <button type="submit" class="px-4 py-2 bg-[#0F766E] hover:bg-teal-800 text-white text-sm font-medium rounded-md">Simpan Quotation Draft</button>
            <a href="{{ route('orders.show', $order) }}" class="px-4 py-2 border border-zinc-300 text-sm text-zinc-700 rounded-md hover:bg-zinc-50">Batal</a>
        </div>
    </form>
</div>
@endsection
