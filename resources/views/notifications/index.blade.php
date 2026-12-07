@extends('layouts.app')

@section('title', 'Notifikasi — Temu Acara ERP')
@section('breadcrumb', 'Notifikasi')

@section('content')
<div class="flex items-center justify-between">
    <div>
        <h1 class="text-lg font-semibold text-zinc-900">Notifikasi</h1>
        <p class="text-xs text-zinc-500">Pembaruan status order, quotation, proyek, dan pembayaran.</p>
    </div>
    <form method="POST" action="{{ route('notifications.read-all') }}">
        @csrf
        <button type="submit" class="px-3 py-1.5 text-xs border border-zinc-300 rounded-md bg-white hover:bg-zinc-50">Tandai Semua Dibaca</button>
    </form>
</div>

<div class="bg-white border border-zinc-200 rounded-md divide-y divide-zinc-200">
    @forelse ($notifications as $notification)
        <div class="p-4 flex items-start justify-between gap-3 {{ $notification->read_at ? 'opacity-70' : 'bg-teal-50/30' }}">
            <div>
                <p class="text-sm font-medium text-zinc-900">{{ $notification->data['title'] ?? 'Notifikasi' }}</p>
                <p class="text-xs text-zinc-600 mt-0.5">{{ $notification->data['message'] ?? '' }}</p>
                <p class="text-[11px] font-mono text-zinc-400 mt-1">{{ $notification->created_at->format('d M Y H:i') }}</p>
            </div>
            <div class="flex items-center gap-2">
                @if (!empty($notification->data['action_url']))
                    <a href="{{ $notification->data['action_url'] }}" class="text-xs text-[#0F766E] hover:underline">Buka</a>
                @endif
                @if (!$notification->read_at)
                    <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                        @csrf
                        <button type="submit" class="text-xs text-zinc-500 hover:underline">Baca</button>
                    </form>
                @endif
            </div>
        </div>
    @empty
        <p class="p-6 text-center text-xs text-zinc-500">Tidak ada notifikasi.</p>
    @endforelse
</div>
<div>{{ $notifications->links() }}</div>
@endsection
