@extends('layouts.app')

@section('title', 'Reviews — Temu Acara ERP')
@section('breadcrumb', 'Reviews')

@section('content')
<div>
    <h1 class="text-lg font-semibold text-zinc-900">Ulasan Pelanggan & Evaluasi Proyek</h1>
    <p class="text-xs text-zinc-500">Penilaian layanan setelah acara selesai.</p>
</div>

<div class="bg-white border border-zinc-200 rounded-md divide-y divide-zinc-200">
    @forelse ($reviews as $review)
        <div class="p-4 space-y-1.5">
            <div class="flex items-center justify-between">
                <p class="text-sm font-semibold text-zinc-900">{{ $review->project->name }}</p>
                <span class="font-mono text-xs px-2 py-0.5 bg-amber-50 text-amber-700 border border-amber-200 rounded">{{ $review->overall_rating }} / 5</span>
            </div>
            <p class="text-xs text-zinc-500">Pelanggan: {{ $review->customer->name }} · <span class="font-mono">{{ $review->created_at->format('d M Y') }}</span></p>
            @if ($review->comment)
                <p class="text-sm text-zinc-700">{{ $review->comment }}</p>
            @endif
            @if (!auth()->user()->isCustomer() && $review->internal_evaluation)
                <p class="text-xs text-zinc-600 bg-zinc-50 border border-zinc-200 rounded p-2 mt-2">
                    <strong>Evaluasi Internal:</strong> {{ $review->internal_evaluation }}
                </p>
            @endif
        </div>
    @empty
        <p class="p-6 text-center text-xs text-zinc-500">Belum ada ulasan proyek.</p>
    @endforelse
</div>
<div>{{ $reviews->links() }}</div>
@endsection
