@extends('layouts.app')

@section('title', "{$project->project_number} — Temu Acara ERP")
@section('breadcrumb', "Projects / {$project->project_number}")

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <div>
        <div class="flex items-center gap-2.5">
            <h1 class="text-lg font-semibold text-zinc-900">{{ $project->name }}</h1>
            <span class="px-2 py-0.5 text-xs border rounded {{ $project->status->badgeColor() }}">{{ $project->status->label() }}</span>
        </div>
        <p class="text-xs font-mono text-zinc-500 mt-0.5">{{ $project->project_number }} · {{ $project->event_date->format('d M Y') }} · {{ $project->location }}</p>
    </div>
    <div class="text-right">
        <p class="text-xs text-zinc-500">Progres Proyek</p>
        <p class="text-lg font-semibold font-mono tabular-nums text-[#0F766E]">{{ $project->progress_percentage }}%</p>
    </div>
</div>

@if (!$isVendorView && !$project->dp_verified && $project->status === \App\Shared\Enums\ProjectStatus::Planned)
    <div class="p-3 rounded-md bg-amber-50 border border-amber-200 text-amber-800 text-xs">
        Prasyarat Aktif: Pembayaran DP belum diverifikasi oleh Finance. Transisi ke status <strong>Ongoing</strong> ditahan kecuali dengan approval pengecualian Operations Manager.
    </div>
@endif

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <div class="lg:col-span-2 space-y-5">
        <!-- Tasks List -->
        <div class="bg-white border border-zinc-200 rounded-md overflow-hidden">
            <div class="px-4 py-3 border-b border-zinc-200 flex items-center justify-between">
                <h2 class="text-sm font-semibold text-zinc-900">Daftar Task & Subtask</h2>
            </div>
            <div class="divide-y divide-zinc-200">
                @forelse ($project->tasks as $task)
                    <div class="p-4 space-y-2">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <div class="flex items-center gap-2">
                                    <p class="text-sm font-medium text-zinc-900">{{ $task->title }}</p>
                                    <span class="px-1.5 py-0.5 text-[11px] border rounded {{ $task->priority->badgeColor() }}">{{ $task->priority->label() }}</span>
                                    <span class="px-1.5 py-0.5 text-[11px] border rounded {{ $task->status->badgeColor() }}">{{ $task->status->label() }}</span>
                                </div>
                                <p class="text-xs text-zinc-500 mt-0.5">
                                    Assignee: {{ $task->assignedUser?->name ?? $task->assignedVendor?->company_name ?? 'Belum ditugaskan' }}
                                    @if ($task->dependsOnTask)
                                        · Prasyarat: <span class="text-zinc-700">{{ $task->dependsOnTask->title }}</span>
                                    @endif
                                    @if ($task->due_date)
                                        · Tenggat: <span class="font-mono">{{ $task->due_date->format('d M Y') }}</span>
                                    @endif
                                </p>
                            </div>
                            <div class="text-right text-xs font-mono">
                                <p class="font-semibold text-zinc-900">{{ $task->progress_percentage }}%</p>
                                @if ($task->vendor_fee)
                                    <p class="text-zinc-500">Fee: {{ \App\Shared\Support\Money::formatIdr($task->vendor_fee) }}</p>
                                @endif
                            </div>
                        </div>

                        @can('updateProgress', $task)
                            <form method="POST" action="{{ route('tasks.updates.store', $task) }}" class="pt-2 flex flex-wrap items-center gap-2">
                                @csrf
                                <select name="status" class="px-2 py-1 text-xs border border-zinc-300 rounded bg-white">
                                    @foreach (\App\Shared\Enums\TaskStatus::cases() as $ts)
                                        <option value="{{ $ts->value }}" @selected($task->status === $ts)>{{ $ts->label() }}</option>
                                    @endforeach
                                </select>
                                <input type="number" name="progress_percentage" value="{{ $task->progress_percentage }}" min="0" max="100" class="w-16 px-2 py-1 text-xs border border-zinc-300 rounded font-mono">
                                <input type="text" name="notes" placeholder="Catatan progres..." required class="flex-1 min-w-[160px] px-2 py-1 text-xs border border-zinc-300 rounded">
                                <button type="submit" class="px-2.5 py-1 bg-zinc-900 text-white text-xs rounded">Update</button>
                            </form>
                        @endcan
                    </div>
                @empty
                    <p class="px-4 py-6 text-xs text-zinc-500 text-center">Belum ada task pada proyek ini.</p>
                @endforelse
            </div>
        </div>

        @can('manage', $project)
            <div class="bg-white border border-zinc-200 rounded-md p-4">
                <h2 class="text-sm font-semibold text-zinc-900 mb-3">Tambah Task Baru</h2>
                <form method="POST" action="{{ route('projects.tasks.store', $project) }}" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @csrf
                    <input type="text" name="title" placeholder="Judul task" required class="sm:col-span-2 px-3 py-1.5 text-sm border border-zinc-300 rounded-md">
                    <select name="priority" class="px-3 py-1.5 text-sm border border-zinc-300 rounded-md bg-white">
                        @foreach (\App\Shared\Enums\TaskPriority::cases() as $pr)
                            <option value="{{ $pr->value }}">{{ $pr->label() }}</option>
                        @endforeach
                    </select>
                    <input type="date" name="due_date" class="px-3 py-1.5 text-sm border border-zinc-300 rounded-md font-mono">
                    <select name="assigned_user_id" class="px-3 py-1.5 text-sm border border-zinc-300 rounded-md bg-white">
                        <option value="">-- Staff Internal --</option>
                        @foreach ($staffUsers as $su)
                            <option value="{{ $su->id }}">{{ $su->name }}</option>
                        @endforeach
                    </select>
                    <select name="assigned_vendor_id" class="px-3 py-1.5 text-sm border border-zinc-300 rounded-md bg-white">
                        <option value="">-- Vendor Eksternal --</option>
                        @foreach ($vendors as $v)
                            <option value="{{ $v->id }}">{{ $v->company_name }}</option>
                        @endforeach
                    </select>
                    <select name="depends_on_task_id" class="px-3 py-1.5 text-sm border border-zinc-300 rounded-md bg-white">
                        <option value="">-- Tanpa Dependency --</option>
                        @foreach ($project->tasks as $t)
                            <option value="{{ $t->id }}">Setelah: {{ $t->title }}</option>
                        @endforeach
                    </select>
                    <input type="number" name="vendor_fee" placeholder="Fee Vendor (opsional)" class="px-3 py-1.5 text-sm border border-zinc-300 rounded-md font-mono">
                    <button type="submit" class="sm:col-span-2 py-2 bg-[#0F766E] text-white text-xs font-medium rounded-md">Simpan Task</button>
                </form>
            </div>
        @endcan

        <!-- Customer Review & Internal Evaluation -->
        @if (!$isVendorView && $project->status === \App\Shared\Enums\ProjectStatus::Completed)
            <div class="bg-white border border-zinc-200 rounded-md p-4 space-y-4">
                <h2 class="text-sm font-semibold text-zinc-900">Ulasan & Evaluasi Proyek</h2>
                @if ($project->review)
                    <div class="p-3 bg-zinc-50 border border-zinc-200 rounded text-sm">
                        <p class="font-medium">Rating Pelanggan: <span class="font-mono">{{ $project->review->overall_rating }}/5</span></p>
                        <p class="text-zinc-700 mt-1">{{ $project->review->comment }}</p>
                    </div>
                @endif

                @can('submit', [\App\Modules\Reviews\Models\Review::class, $project])
                    <form method="POST" action="{{ route('projects.review.store', $project) }}" class="space-y-3">
                        @csrf
                        <div>
                            <label class="block text-xs font-medium text-zinc-700 mb-1">Rating Keseluruhan (1-5)</label>
                            <select name="overall_rating" required class="px-3 py-1.5 text-sm border border-zinc-300 rounded-md bg-white">
                                @for ($r = 5; $r >= 1; $r--)
                                    <option value="{{ $r }}">{{ $r }} Bintang</option>
                                @endfor
                            </select>
                        </div>
                        <textarea name="comment" rows="2" placeholder="Bagikan pengalaman acara Anda..." class="w-full px-3 py-1.5 text-sm border border-zinc-300 rounded-md"></textarea>
                        <button type="submit" class="px-4 py-2 bg-[#0F766E] text-white text-xs font-medium rounded-md">Kirim Ulasan</button>
                    </form>
                @endcan

                @can('evaluate', [\App\Modules\Reviews\Models\Review::class, $project])
                    <form method="POST" action="{{ route('projects.evaluation.store', $project) }}" class="pt-3 border-t border-zinc-200 space-y-2">
                        @csrf
                        <label class="block text-xs font-medium text-zinc-700">Evaluasi Internal Tim</label>
                        <textarea name="internal_evaluation" rows="2" required class="w-full px-3 py-1.5 text-sm border border-zinc-300 rounded-md">{{ $project->review?->internal_evaluation }}</textarea>
                        <button type="submit" class="px-3 py-1.5 bg-zinc-900 text-white text-xs rounded-md">Simpan Evaluasi Internal</button>
                    </form>
                @endcan
            </div>
        @endif
    </div>

    <div class="space-y-5">
        @can('manage', $project)
            @if ($allowedTransitions !== [])
                <div class="bg-white border border-zinc-200 rounded-md p-4">
                    <h2 class="text-sm font-semibold text-zinc-900 mb-3">Transisi Status Proyek</h2>
                    <form method="POST" action="{{ route('projects.status', $project) }}" class="space-y-3">
                        @csrf
                        <select name="target_status" class="w-full px-3 py-1.5 text-sm border border-zinc-300 rounded-md bg-white">
                            @foreach ($allowedTransitions as $tr)
                                <option value="{{ $tr->value }}">{{ $tr->label() }}</option>
                            @endforeach
                        </select>
                        @if (!$project->dp_verified && auth()->user()->hasAnyRole(['super_admin', 'operations_manager']))
                            <label class="flex items-center gap-1.5 text-xs text-zinc-600">
                                <input type="checkbox" name="bypass_dp" value="1" class="rounded border-zinc-300">
                                Pengecualian DP (Approval Manager)
                            </label>
                            <input type="text" name="bypass_reason" placeholder="Alasan pengecualian DP..." class="w-full px-3 py-1.5 text-xs border border-zinc-300 rounded-md">
                        @endif
                        <button type="submit" class="w-full py-2 bg-[#0F766E] text-white text-xs font-medium rounded-md">Ubah Status</button>
                    </form>
                </div>
            @endif

            <div class="bg-white border border-zinc-200 rounded-md p-4">
                <h2 class="text-sm font-semibold text-zinc-900 mb-3">Project Manager & Tim</h2>
                <form method="POST" action="{{ route('projects.manager', $project) }}" class="space-y-2 mb-4">
                    @csrf
                    <select name="manager_id" required class="w-full px-3 py-1.5 text-sm border border-zinc-300 rounded-md bg-white">
                        <option value="">-- Pilih Manager --</option>
                        @foreach ($staffUsers as $su)
                            <option value="{{ $su->id }}" @selected($project->manager_id === $su->id)>{{ $su->name }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="w-full py-1.5 border border-zinc-300 text-xs rounded-md hover:bg-zinc-50">Tetapkan Manager</button>
                </form>

                <div class="space-y-1 text-xs text-zinc-600">
                    @foreach ($project->members as $member)
                        <p>{{ $member->user->name }} <span class="text-zinc-400">({{ $member->role_in_project }})</span></p>
                    @endforeach
                </div>
            </div>
        @endcan
    </div>
</div>
@endsection
