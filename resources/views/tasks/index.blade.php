@extends('layouts.app')

@section('title', 'Tasks — Temu Acara ERP')
@section('breadcrumb', 'Tasks')

@section('content')
<div>
    <h1 class="text-lg font-semibold text-zinc-900">Daftar Task Operasional</h1>
    <p class="text-xs text-zinc-500">{{ $isVendorView ? 'Menampilkan hanya task yang ditugaskan kepada vendor Anda.' : 'Pelacakan task proyek, prioritas, dan tenggat waktu.' }}</p>
</div>

<div class="bg-white border border-zinc-200 rounded-md overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-zinc-50 border-b border-zinc-200 text-xs text-zinc-500">
                <tr>
                    <th class="px-4 py-2.5">Task</th>
                    <th class="px-4 py-2.5">Proyek</th>
                    <th class="px-4 py-2.5">Prioritas</th>
                    <th class="px-4 py-2.5">Tenggat</th>
                    <th class="px-4 py-2.5 text-right">Progres</th>
                    <th class="px-4 py-2.5">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200">
                @forelse ($tasks as $task)
                    <tr class="hover:bg-zinc-50">
                        <td class="px-4 py-2.5 font-medium text-zinc-900">{{ $task->title }}</td>
                        <td class="px-4 py-2.5">
                            <a href="{{ route('projects.show', $task->project) }}" class="text-xs text-[#0F766E] hover:underline">{{ $task->project->name }}</a>
                        </td>
                        <td class="px-4 py-2.5"><span class="px-2 py-0.5 text-xs border rounded {{ $task->priority->badgeColor() }}">{{ $task->priority->label() }}</span></td>
                        <td class="px-4 py-2.5 font-mono text-xs text-zinc-600">{{ $task->due_date?->format('d M Y') ?? '-' }}</td>
                        <td class="px-4 py-2.5 font-mono tabular-nums text-right">{{ $task->progress_percentage }}%</td>
                        <td class="px-4 py-2.5"><span class="px-2 py-0.5 text-xs border rounded {{ $task->status->badgeColor() }}">{{ $task->status->label() }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-xs text-zinc-500">Belum ada task.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-4 py-3 border-t border-zinc-200">{{ $tasks->links() }}</div>
</div>
@endsection
