@extends('layouts.app')

@section('title', 'Manajemen Akun — Temu Acara ERP')
@section('breadcrumb', 'Administrasi / Manajemen Akun')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <div>
        <h1 class="text-lg font-semibold text-zinc-900">Manajemen Akun & Role</h1>
        <p class="text-xs text-zinc-500">Kelola pengguna, penetapan role RBAC, dan status aktif akun.</p>
    </div>
    <form method="GET" action="{{ route('users.index') }}" class="flex gap-2">
        <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama atau email..." class="px-3 py-1.5 text-sm border border-zinc-300 rounded-md bg-white">
        <button type="submit" class="px-3 py-1.5 text-sm border border-zinc-300 rounded-md bg-white hover:bg-zinc-50">Cari</button>
    </form>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <div class="lg:col-span-2 bg-white border border-zinc-200 rounded-md overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-zinc-50 border-b border-zinc-200 text-xs text-zinc-500">
                    <tr>
                        <th class="px-4 py-2.5">Pengguna</th>
                        <th class="px-4 py-2.5">Telepon</th>
                        <th class="px-4 py-2.5">Role</th>
                        <th class="px-4 py-2.5">Status</th>
                        <th class="px-4 py-2.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200">
                    @foreach ($users as $u)
                        <tr>
                            <td class="px-4 py-2.5">
                                <p class="font-medium text-zinc-900">{{ $u->name }}</p>
                                <p class="text-xs text-zinc-500">{{ $u->email }}</p>
                            </td>
                            <td class="px-4 py-2.5 font-mono text-xs text-zinc-600">{{ $u->phone ?? '-' }}</td>
                            <td class="px-4 py-2.5 text-xs text-zinc-700">{{ $u->primaryRoleLabel() }}</td>
                            <td class="px-4 py-2.5">
                                <span class="px-2 py-0.5 text-xs border rounded {{ $u->is_active ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200' }}">
                                    {{ $u->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="px-4 py-2.5 text-right">
                                <form method="POST" action="{{ route('users.toggle-active', $u) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="px-2.5 py-1 text-xs border border-zinc-300 rounded hover:bg-zinc-50">
                                        {{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-zinc-200">{{ $users->links() }}</div>
    </div>

    <div class="bg-white border border-zinc-200 rounded-md p-4 h-fit">
        <h2 class="text-sm font-semibold text-zinc-900 mb-3">Tambah Pengguna Baru</h2>
        <form method="POST" action="{{ route('users.store') }}" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-medium text-zinc-700 mb-1">Nama</label>
                <input type="text" name="name" required class="w-full px-3 py-1.5 text-sm border border-zinc-300 rounded-md">
            </div>
            <div>
                <label class="block text-xs font-medium text-zinc-700 mb-1">Email</label>
                <input type="email" name="email" required class="w-full px-3 py-1.5 text-sm border border-zinc-300 rounded-md">
            </div>
            <div>
                <label class="block text-xs font-medium text-zinc-700 mb-1">Telepon</label>
                <input type="text" name="phone" class="w-full px-3 py-1.5 text-sm border border-zinc-300 rounded-md">
            </div>
            <div>
                <label class="block text-xs font-medium text-zinc-700 mb-1">Role</label>
                <select name="role" required class="w-full px-3 py-1.5 text-sm border border-zinc-300 rounded-md bg-white">
                    @foreach ($roles as $role)
                        <option value="{{ $role->value }}">{{ $role->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-zinc-700 mb-1">Kata Sandi</label>
                <input type="password" name="password" required class="w-full px-3 py-1.5 text-sm border border-zinc-300 rounded-md">
            </div>
            <button type="submit" class="w-full py-2 bg-[#0F766E] hover:bg-teal-800 text-white text-sm font-medium rounded-md">
                Buat Akun
            </button>
        </form>
    </div>
</div>
@endsection
