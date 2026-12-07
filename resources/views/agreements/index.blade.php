@extends('layouts.app')

@section('title', 'Agreements — Temu Acara ERP')
@section('breadcrumb', 'Agreements')

@section('content')
<div>
    <h1 class="text-lg font-semibold text-zinc-900">Perjanjian Layanan (Agreements)</h1>
    <p class="text-xs text-zinc-500">Dokumen final bersifat read-only; perubahan setelah aktif hanya melalui adendum.</p>
</div>

<div class="bg-white border border-zinc-200 rounded-md overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-zinc-50 border-b border-zinc-200 text-xs text-zinc-500">
                <tr>
                    <th class="px-4 py-2.5">Nomor Perjanjian</th>
                    <th class="px-4 py-2.5">Acara</th>
                    <th class="px-4 py-2.5">Pelanggan</th>
                    <th class="px-4 py-2.5 text-right">Total Nilai</th>
                    <th class="px-4 py-2.5">Status</th>
                    <th class="px-4 py-2.5 text-right">PDF</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200">
                @forelse ($agreements as $agr)
                    <tr class="hover:bg-zinc-50">
                        <td class="px-4 py-2.5 font-mono text-xs">
                            <a href="{{ route('agreements.show', $agr) }}" class="text-[#0F766E] font-medium hover:underline">{{ $agr->agreement_number }}</a>
                        </td>
                        <td class="px-4 py-2.5 font-medium text-zinc-900">{{ $agr->order->event_name }}</td>
                        <td class="px-4 py-2.5 text-zinc-700">{{ $agr->customer->name }}</td>
                        <td class="px-4 py-2.5 font-mono tabular-nums text-right">{{ \App\Shared\Support\Money::formatIdr($agr->total_amount) }}</td>
                        <td class="px-4 py-2.5"><span class="px-2 py-0.5 text-xs border rounded {{ $agr->status->badgeColor() }}">{{ $agr->status->label() }}</span></td>
                        <td class="px-4 py-2.5 text-right">
                            <a href="{{ route('agreements.pdf', $agr) }}" class="text-xs text-zinc-700 hover:underline">Unduh PDF</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-xs text-zinc-500">Belum ada perjanjian.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-4 py-3 border-t border-zinc-200">{{ $agreements->links() }}</div>
</div>
@endsection
