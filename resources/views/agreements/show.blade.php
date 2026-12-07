@extends('layouts.app')

@section('title', "{$agreement->agreement_number} — Temu Acara ERP")
@section('breadcrumb', "Agreements / {$agreement->agreement_number}")

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <div>
        <div class="flex items-center gap-2.5">
            <h1 class="text-lg font-semibold font-mono text-zinc-900">{{ $agreement->agreement_number }}</h1>
            <span class="px-2 py-0.5 text-xs border rounded {{ $agreement->status->badgeColor() }}">{{ $agreement->status->label() }}</span>
        </div>
        <p class="text-xs text-zinc-500 mt-0.5">{{ $agreement->order->event_name }} · Ref. Quotation <span class="font-mono">{{ $agreement->quotation->quotation_number }} v{{ $agreement->quotation_version }}</span></p>
    </div>
    <div class="flex items-center gap-2">
        <a href="{{ route('agreements.pdf', $agreement) }}" class="px-3.5 py-2 bg-[#0F766E] hover:bg-teal-800 text-white text-xs font-medium rounded-md">
            Ekspor PDF
        </a>
        @if ($agreement->project)
            <a href="{{ route('projects.show', $agreement->project) }}" class="px-3.5 py-2 border border-zinc-300 text-zinc-700 text-xs font-medium rounded-md hover:bg-zinc-50">
                Lihat Proyek {{ $agreement->project->project_number }}
            </a>
        @endif
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <div class="lg:col-span-2 space-y-5">
        <div class="bg-white border border-zinc-200 rounded-md p-5 space-y-4">
            <h2 class="text-sm font-semibold text-zinc-900">Ringkasan Perjanjian (Read-Only)</h2>
            <dl class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-sm">
                <div><dt class="text-xs text-zinc-500">Total Nilai</dt><dd class="font-mono font-semibold text-zinc-900">{{ \App\Shared\Support\Money::formatIdr($agreement->total_amount) }}</dd></div>
                <div><dt class="text-xs text-zinc-500">DP ({{ $agreement->dp_percentage }}%)</dt><dd class="font-mono text-zinc-900">{{ \App\Shared\Support\Money::formatIdr($agreement->dp_amount) }}</dd></div>
                <div><dt class="text-xs text-zinc-500">Disetujui Pada</dt><dd class="font-mono text-xs text-zinc-900">{{ $agreement->accepted_at->format('d M Y H:i') }}</dd></div>
            </dl>
            <div class="pt-3 border-t border-zinc-100">
                <p class="text-xs text-zinc-500 mb-1">Syarat & Ketentuan</p>
                <p class="text-sm text-zinc-800 whitespace-pre-line">{{ $agreement->terms_and_conditions }}</p>
            </div>
        </div>

        <div class="bg-white border border-zinc-200 rounded-md p-5">
            <h2 class="text-sm font-semibold text-zinc-900 mb-3">Riwayat Adendum Perjanjian</h2>
            <div class="space-y-3 mb-4">
                @forelse ($agreement->amendments as $amd)
                    <div class="p-3 border border-zinc-200 rounded-md flex items-start justify-between gap-3">
                        <div>
                            <p class="text-xs font-mono text-zinc-500">{{ $amd->amendment_number }} · {{ strtoupper($amd->status) }}</p>
                            <p class="text-sm font-medium text-zinc-900">{{ $amd->title }}</p>
                            <p class="text-xs text-zinc-600 mt-1">{{ $amd->description }}</p>
                            <p class="text-xs font-mono text-zinc-700 mt-1">Selisih: {{ \App\Shared\Support\Money::formatIdr($amd->amount_delta) }} → Total Baru: {{ \App\Shared\Support\Money::formatIdr($amd->new_total_amount) }}</p>
                        </div>
                        @if ($amd->status === 'pending')
                            @can('approveAmendment', $agreement)
                                <form method="POST" action="{{ route('agreements.amendments.approve', [$agreement, $amd]) }}">
                                    @csrf
                                    <button type="submit" class="px-3 py-1.5 bg-[#0F766E] text-white text-xs rounded-md">Setujui</button>
                                </form>
                            @endcan
                        @endif
                    </div>
                @empty
                    <p class="text-xs text-zinc-500">Belum ada adendum.</p>
                @endforelse
            </div>

            @can('requestAmendment', $agreement)
                <form method="POST" action="{{ route('agreements.amendments.store', $agreement) }}" class="pt-3 border-t border-zinc-200 space-y-2.5">
                    @csrf
                    <p class="text-xs font-medium text-zinc-700">Ajukan Adendum Baru</p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <input type="text" name="title" placeholder="Judul adendum" required class="px-3 py-1.5 text-sm border border-zinc-300 rounded-md">
                        <input type="number" name="amount_delta" placeholder="Selisih nilai (+/- IDR)" required class="px-3 py-1.5 text-sm border border-zinc-300 rounded-md font-mono">
                    </div>
                    <textarea name="description" rows="2" placeholder="Deskripsi perubahan lingkup..." required class="w-full px-3 py-1.5 text-sm border border-zinc-300 rounded-md"></textarea>
                    <button type="submit" class="px-3 py-1.5 bg-zinc-900 text-white text-xs font-medium rounded-md">Kirim Pengajuan Adendum</button>
                </form>
            @endcan
        </div>
    </div>

    <div class="bg-white border border-zinc-200 rounded-md p-4 h-fit">
        <h2 class="text-sm font-semibold text-zinc-900 mb-3">Tagihan Terkait</h2>
        <div class="space-y-2">
            @foreach ($agreement->invoices as $inv)
                <a href="{{ route('invoices.show', $inv) }}" class="block p-3 border border-zinc-200 rounded hover:bg-zinc-50">
                    <div class="flex justify-between text-xs">
                        <span class="font-mono font-medium text-[#0F766E]">{{ $inv->invoice_number }}</span>
                        <span class="px-1.5 py-0.5 border rounded {{ $inv->status->badgeColor() }}">{{ $inv->status->label() }}</span>
                    </div>
                    <p class="text-xs text-zinc-500 mt-1">{{ $inv->type->label() }} · Sisa: <span class="font-mono text-zinc-900">{{ \App\Shared\Support\Money::formatIdr($inv->balance_due) }}</span></p>
                </a>
            @endforeach
        </div>
    </div>
</div>
@endsection
