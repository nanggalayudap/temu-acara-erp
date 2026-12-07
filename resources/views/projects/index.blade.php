@extends('layouts.app')

@section('title', 'Projects — Temu Acara ERP')
@section('breadcrumb', 'Projects')

@section('content')
<div>
    <h1 class="text-lg font-semibold text-zinc-900">Manajemen Proyek Acara</h1>
    <p class="text-xs text-zinc-500">Pelaksanaan proyek dimulai setelah DP terverifikasi atau pengecualian resmi Operations Manager.</p>
</div>

<div class="bg-white border border-zinc-200 rounded-md overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-zinc-50 border-b border-zinc-200 text-xs text-zinc-500">
                <tr>
                    <th class="px-4 py-2.5">Nomor Proyek</th>
                    <th class="px-4 py-2.5">Nama Acara</th>
                    <th class="px-4 py-2.5">Tanggal</th>
                    <th class="px-4 py-2.5">Manager</th>
                    <th class="px-4 py-2.5">DP</th>
                    <th class="px-4 py-2.5 text-right">Progres</th>
                    <th class="px-4 py-2.5">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200">
                @forelse ($projects as $project)
                    <tr class="hover:bg-zinc-50">
                        <td class="px-4 py-2.5 font-mono text-xs">
                            <a href="{{ route('projects.show', $project) }}" class="text-[#0F766E] font-medium hover:underline">{{ $project->project_number }}</a>
                        </td>
                        <td class="px-4 py-2.5 font-medium text-zinc-900">{{ $project->name }}</td>
                        <td class="px-4 py-2.5 font-mono text-xs text-zinc-600">{{ $project->event_date->format('d M Y') }}</td>
                        <td class="px-4 py-2.5 text-zinc-700">{{ $project->manager?->name ?? '-' }}</td>
                        <td class="px-4 py-2.5 text-xs">
                            <span class="px-2 py-0.5 border rounded {{ $project->dp_verified ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-amber-50 text-amber-700 border-amber-200' }}">
                                {{ $project->dp_verified ? 'Terverifikasi' : ($project->dp_bypass_approved_by ? 'Bypass' : 'Belum DP') }}
                            </span>
                        </td>
                        <td class="px-4 py-2.5 font-mono tabular-nums text-right">{{ $project->progress_percentage }}%</td>
                        <td class="px-4 py-2.5"><span class="px-2 py-0.5 text-xs border rounded {{ $project->status->badgeColor() }}">{{ $project->status->label() }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-8 text-center text-xs text-zinc-500">Belum ada proyek.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-4 py-3 border-t border-zinc-200">{{ $projects->links() }}</div>
</div>
@endsection
