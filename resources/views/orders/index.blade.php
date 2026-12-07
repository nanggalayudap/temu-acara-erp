@extends('layouts.app')

@section('title', 'Orders — Temu Acara ERP')
@section('breadcrumb', 'Orders')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <div>
        <h1 class="text-lg font-semibold text-zinc-900">Daftar Order Acara</h1>
        <p class="text-xs text-zinc-500">Pelacakan pengajuan acara, bentrok jadwal, dan riwayat status.</p>
    </div>
    <div class="flex items-center gap-2">
        <form method="GET" action="{{ route('orders.index') }}" class="flex gap-2">
            <input type="text" name="q" value="{{ $search }}" placeholder="Nomor / nama acara..." class="px-3 py-1.5 text-sm border border-zinc-300 rounded-md bg-white">
            <select name="status" class="px-3 py-1.5 text-sm border border-zinc-300 rounded-md bg-white">
                <option value="">Semua Status</option>
                @foreach ($statuses as $st)
                    <option value="{{ $st->value }}" @selected($selectedStatus === $st->value)>{{ $st->label() }}</option>
                @endforeach
            </select>
            <button type="submit" class="px-3 py-1.5 text-sm border border-zinc-300 rounded-md bg-white hover:bg-zinc-50">Filter</button>
        </form>
        @can('create', \App\Modules\Orders\Models\Order::class)
            <a href="{{ route('orders.create') }}" class="px-3.5 py-1.5 bg-[#0F766E] hover:bg-teal-800 text-white text-sm font-medium rounded-md">+ Order</a>
        @endcan
    </div>
</div>

<div class="bg-white border border-zinc-200 rounded-md overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-zinc-50 border-b border-zinc-200 text-xs text-zinc-500">
                <tr>
                    <th class="px-4 py-2.5">Nomor Order</th>
                    <th class="px-4 py-2.5">Acara</th>
                    <th class="px-4 py-2.5">Pelanggan</th>
                    <th class="px-4 py-2.5">Tanggal</th>
                    <th class="px-4 py-2.5 text-right">Tamu</th>
                    <th class="px-4 py-2.5">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200">
                @forelse ($orders as $order)
                    <tr class="hover:bg-zinc-50">
                        <td class="px-4 py-2.5 font-mono text-xs">
                            <a href="{{ route('orders.show', $order) }}" class="text-[#0F766E] font-medium hover:underline">{{ $order->order_number }}</a>
                            @if ($order->conflict_warning)
                                <span class="ml-1 px-1.5 py-0.5 text-[10px] bg-amber-50 text-amber-700 border border-amber-200 rounded">Bentrok</span>
                            @endif
                        </td>
                        <td class="px-4 py-2.5">
                            <p class="font-medium text-zinc-900">{{ $order->event_name }}</p>
                            <p class="text-xs text-zinc-500">{{ $order->location }}</p>
                        </td>
                        <td class="px-4 py-2.5 text-zinc-700">{{ $order->customer->name }}</td>
                        <td class="px-4 py-2.5 font-mono text-xs text-zinc-600">{{ $order->event_date->format('d M Y') }}</td>
                        <td class="px-4 py-2.5 font-mono tabular-nums text-right text-zinc-700">{{ $order->estimated_guests }}</td>
                        <td class="px-4 py-2.5">
                            <span class="px-2 py-0.5 text-xs border rounded {{ $order->status->badgeColor() }}">{{ $order->status->label() }}</span>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-xs text-zinc-500">Tidak ada data order.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-4 py-3 border-t border-zinc-200">{{ $orders->links() }}</div>
</div>
@endsection
