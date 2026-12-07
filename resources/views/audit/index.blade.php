@extends('layouts.app')

@section('title', 'Audit Trail — Temu Acara ERP')
@section('breadcrumb', 'Administrasi / Audit Trail')

@section('content')
<div>
    <h1 class="text-lg font-semibold text-zinc-900">Audit Trail Sistem</h1>
    <p class="text-xs text-zinc-500">Rekam jejak aktor, aksi, entitas, perubahan nilai, dan alamat IP.</p>
</div>

<div class="bg-white border border-zinc-200 rounded-md overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-zinc-50 border-b border-zinc-200 text-xs text-zinc-500">
                <tr>
                    <th class="px-4 py-2.5">Waktu</th>
                    <th class="px-4 py-2.5">Aktor</th>
                    <th class="px-4 py-2.5">Aksi</th>
                    <th class="px-4 py-2.5">Entitas</th>
                    <th class="px-4 py-2.5">IP</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200">
                @forelse ($logs as $log)
                    <tr>
                        <td class="px-4 py-2.5 font-mono text-xs text-zinc-600">{{ $log->created_at->format('d M Y H:i:s') }}</td>
                        <td class="px-4 py-2.5 text-zinc-900">{{ $log->actor?->name ?? 'System' }}</td>
                        <td class="px-4 py-2.5 font-mono text-xs text-[#0F766E]">{{ $log->action }}</td>
                        <td class="px-4 py-2.5 font-mono text-xs text-zinc-600">{{ class_basename($log->auditable_type) }} #{{ \Illuminate\Support\Str::limit($log->auditable_id, 8, '') }}</td>
                        <td class="px-4 py-2.5 font-mono text-xs text-zinc-500">{{ $log->ip_address ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-xs text-zinc-500">Belum ada log audit.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-4 py-3 border-t border-zinc-200">{{ $logs->links() }}</div>
</div>
@endsection
