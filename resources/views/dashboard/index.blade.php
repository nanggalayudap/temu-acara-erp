@extends('layouts.app')

@section('title', 'Dashboard — Temu Acara ERP')
@section('breadcrumb', 'Dashboard')

@section('content')
<div class="flex items-center justify-between">
    <div>
        <h1 class="text-lg font-semibold text-zinc-900">Ringkasan Operasional</h1>
        <p class="text-xs text-zinc-500">Masuk sebagai {{ auth()->user()->name }} ({{ auth()->user()->primaryRoleLabel() }})</p>
    </div>
    @if (auth()->user()->isCustomer() || auth()->user()->hasAnyRole(['super_admin', 'admin_sales']))
        <a href="{{ route('orders.create') }}" class="px-3.5 py-2 bg-[#0F766E] hover:bg-teal-800 text-white text-xs font-medium rounded-md">
            + Buat Order Baru
        </a>
    @endif
</div>

@if ($mode === 'customer')
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white border border-zinc-200 rounded-md p-4">
            <p class="text-xs text-zinc-500">Total Order</p>
            <p class="mt-1 text-2xl font-semibold font-mono tabular-nums text-zinc-900">{{ $stats['orders_total'] }}</p>
        </div>
        <div class="bg-white border border-zinc-200 rounded-md p-4">
            <p class="text-xs text-zinc-500">Perjanjian Aktif</p>
            <p class="mt-1 text-2xl font-semibold font-mono tabular-nums text-zinc-900">{{ $stats['active_agreements'] }}</p>
        </div>
        <div class="bg-white border border-zinc-200 rounded-md p-4">
            <p class="text-xs text-zinc-500">Proyek Berjalan</p>
            <p class="mt-1 text-2xl font-semibold font-mono tabular-nums text-zinc-900">{{ $stats['active_projects'] }}</p>
        </div>
        <div class="bg-white border border-zinc-200 rounded-md p-4">
            <p class="text-xs text-zinc-500">Sisa Tagihan</p>
            <p class="mt-1 text-xl font-semibold font-mono tabular-nums text-zinc-900">{{ \App\Shared\Support\Money::formatIdr($stats['unpaid_balance']) }}</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="bg-white border border-zinc-200 rounded-md overflow-hidden">
            <div class="px-4 py-3 border-b border-zinc-200 flex items-center justify-between">
                <h2 class="text-sm font-semibold text-zinc-900">Order Terbaru</h2>
                <a href="{{ route('orders.index') }}" class="text-xs text-[#0F766E] hover:underline">Lihat semua</a>
            </div>
            <div class="divide-y divide-zinc-200">
                @forelse ($recentOrders as $order)
                    <a href="{{ route('orders.show', $order) }}" class="px-4 py-3 flex items-center justify-between hover:bg-zinc-50">
                        <div>
                            <p class="text-sm font-medium text-zinc-900">{{ $order->event_name }}</p>
                            <p class="text-xs font-mono text-zinc-500">{{ $order->order_number }} · {{ $order->event_date->format('d M Y') }}</p>
                        </div>
                        <span class="px-2 py-0.5 text-xs border rounded {{ $order->status->badgeColor() }}">{{ $order->status->label() }}</span>
                    </a>
                @empty
                    <p class="px-4 py-6 text-xs text-zinc-500 text-center">Belum ada order.</p>
                @endforelse
            </div>
        </div>

        <div class="bg-white border border-zinc-200 rounded-md overflow-hidden">
            <div class="px-4 py-3 border-b border-zinc-200 flex items-center justify-between">
                <h2 class="text-sm font-semibold text-zinc-900">Tagihan & Pembayaran</h2>
                <a href="{{ route('invoices.index') }}" class="text-xs text-[#0F766E] hover:underline">Lihat semua</a>
            </div>
            <div class="divide-y divide-zinc-200">
                @forelse ($recentInvoices as $invoice)
                    <a href="{{ route('invoices.show', $invoice) }}" class="px-4 py-3 flex items-center justify-between hover:bg-zinc-50">
                        <div>
                            <p class="text-sm font-mono font-medium text-zinc-900">{{ $invoice->invoice_number }}</p>
                            <p class="text-xs text-zinc-500">Jatuh tempo <span class="font-mono">{{ $invoice->due_date->format('d M Y') }}</span></p>
                        </div>
                        <div class="text-right">
                            <p class="text-sm font-mono tabular-nums text-zinc-900">{{ \App\Shared\Support\Money::formatIdr($invoice->balance_due) }}</p>
                            <span class="px-2 py-0.5 text-[11px] border rounded {{ $invoice->status->badgeColor() }}">{{ $invoice->status->label() }}</span>
                        </div>
                    </a>
                @empty
                    <p class="px-4 py-6 text-xs text-zinc-500 text-center">Belum ada tagihan.</p>
                @endforelse
            </div>
        </div>
    </div>
@elseif ($mode === 'vendor')
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white border border-zinc-200 rounded-md p-4">
            <p class="text-xs text-zinc-500">Total Penugasan Task</p>
            <p class="mt-1 text-2xl font-semibold font-mono tabular-nums text-zinc-900">{{ $stats['assigned_tasks'] }}</p>
        </div>
        <div class="bg-white border border-zinc-200 rounded-md p-4">
            <p class="text-xs text-zinc-500">Task Aktif</p>
            <p class="mt-1 text-2xl font-semibold font-mono tabular-nums text-zinc-900">{{ $stats['open_tasks'] }}</p>
        </div>
        <div class="bg-white border border-zinc-200 rounded-md p-4">
            <p class="text-xs text-zinc-500">Task Selesai</p>
            <p class="mt-1 text-2xl font-semibold font-mono tabular-nums text-zinc-900">{{ $stats['completed_tasks'] }}</p>
        </div>
    </div>

    <div class="bg-white border border-zinc-200 rounded-md overflow-hidden">
        <div class="px-4 py-3 border-b border-zinc-200 flex items-center justify-between">
            <h2 class="text-sm font-semibold text-zinc-900">Daftar Penugasan Vendor</h2>
            <a href="{{ route('tasks.index') }}" class="text-xs text-[#0F766E] hover:underline">Kelola task</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-zinc-50 border-b border-zinc-200 text-xs text-zinc-500">
                    <tr>
                        <th class="px-4 py-2.5">Task</th>
                        <th class="px-4 py-2.5">Proyek</th>
                        <th class="px-4 py-2.5">Tenggat</th>
                        <th class="px-4 py-2.5 text-right">Fee Vendor</th>
                        <th class="px-4 py-2.5">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200">
                    @forelse ($assignedTasks as $task)
                        <tr>
                            <td class="px-4 py-2.5 font-medium text-zinc-900">{{ $task->title }}</td>
                            <td class="px-4 py-2.5 text-zinc-600">{{ $task->project->name }}</td>
                            <td class="px-4 py-2.5 font-mono text-xs text-zinc-600">{{ $task->due_date?->format('d M Y') ?? '-' }}</td>
                            <td class="px-4 py-2.5 font-mono tabular-nums text-right text-zinc-900">{{ $task->vendor_fee ? \App\Shared\Support\Money::formatIdr($task->vendor_fee) : '-' }}</td>
                            <td class="px-4 py-2.5"><span class="px-2 py-0.5 text-xs border rounded {{ $task->status->badgeColor() }}">{{ $task->status->label() }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-6 text-center text-xs text-zinc-500">Belum ada penugasan vendor.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@else
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
        <div class="bg-white border border-zinc-200 rounded-md p-4">
            <p class="text-xs text-zinc-500">Order Aktif</p>
            <p class="mt-1 text-2xl font-semibold font-mono tabular-nums text-zinc-900">{{ $stats['open_orders'] }}</p>
        </div>
        <div class="bg-white border border-zinc-200 rounded-md p-4">
            <p class="text-xs text-zinc-500">Butuh Approval</p>
            <p class="mt-1 text-2xl font-semibold font-mono tabular-nums text-zinc-900">{{ $stats['pending_quotations'] }}</p>
        </div>
        <div class="bg-white border border-zinc-200 rounded-md p-4">
            <p class="text-xs text-zinc-500">Proyek Aktif</p>
            <p class="mt-1 text-2xl font-semibold font-mono tabular-nums text-zinc-900">{{ $stats['ongoing_projects'] }}</p>
        </div>
        <div class="bg-white border border-zinc-200 rounded-md p-4">
            <p class="text-xs text-zinc-500">Piutang Berjalan</p>
            <p class="mt-1 text-lg font-semibold font-mono tabular-nums text-zinc-900">{{ \App\Shared\Support\Money::formatIdr($stats['outstanding_ar']) }}</p>
        </div>
        <div class="bg-white border border-zinc-200 rounded-md p-4">
            <p class="text-xs text-zinc-500">Verifikasi Bayar</p>
            <p class="mt-1 text-2xl font-semibold font-mono tabular-nums text-zinc-900">{{ $stats['pending_payments'] }}</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="bg-white border border-zinc-200 rounded-md overflow-hidden">
            <div class="px-4 py-3 border-b border-zinc-200 flex items-center justify-between">
                <h2 class="text-sm font-semibold text-zinc-900">Order Masuk Terbaru</h2>
                <a href="{{ route('orders.index') }}" class="text-xs text-[#0F766E] hover:underline">Lihat semua</a>
            </div>
            <div class="divide-y divide-zinc-200">
                @forelse ($recentOrders as $order)
                    <a href="{{ route('orders.show', $order) }}" class="px-4 py-3 flex items-center justify-between hover:bg-zinc-50">
                        <div>
                            <p class="text-sm font-medium text-zinc-900">{{ $order->event_name }}</p>
                            <p class="text-xs text-zinc-500"><span class="font-mono">{{ $order->order_number }}</span> · {{ $order->customer->name }} · <span class="font-mono">{{ $order->event_date->format('d M Y') }}</span></p>
                        </div>
                        <span class="px-2 py-0.5 text-xs border rounded {{ $order->status->badgeColor() }}">{{ $order->status->label() }}</span>
                    </a>
                @empty
                    <p class="px-4 py-6 text-xs text-zinc-500 text-center">Belum ada order.</p>
                @endforelse
            </div>
        </div>

        <div class="bg-white border border-zinc-200 rounded-md overflow-hidden">
            <div class="px-4 py-3 border-b border-zinc-200 flex items-center justify-between">
                <h2 class="text-sm font-semibold text-zinc-900">Jadwal Proyek Mendatang</h2>
                <a href="{{ route('projects.index') }}" class="text-xs text-[#0F766E] hover:underline">Lihat semua</a>
            </div>
            <div class="divide-y divide-zinc-200">
                @forelse ($upcomingProjects as $project)
                    <a href="{{ route('projects.show', $project) }}" class="px-4 py-3 flex items-center justify-between hover:bg-zinc-50">
                        <div>
                            <p class="text-sm font-medium text-zinc-900">{{ $project->name }}</p>
                            <p class="text-xs text-zinc-500"><span class="font-mono">{{ $project->project_number }}</span> · {{ $project->event_date->format('d M Y') }} · {{ $project->progress_percentage }}%</p>
                        </div>
                        <span class="px-2 py-0.5 text-xs border rounded {{ $project->status->badgeColor() }}">{{ $project->status->label() }}</span>
                    </a>
                @empty
                    <p class="px-4 py-6 text-xs text-zinc-500 text-center">Belum ada proyek aktif.</p>
                @endforelse
            </div>
        </div>
    </div>
@endif
@endsection
