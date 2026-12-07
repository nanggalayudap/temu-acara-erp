@extends('layouts.app')

@section('title', 'Profil Saya — Temu Acara ERP')
@section('breadcrumb', 'Profil Saya')

@section('content')
<div class="max-w-xl bg-white border border-zinc-200 rounded-md p-6">
    <h1 class="text-base font-semibold text-zinc-900 mb-4">Pengaturan Profil</h1>

    <form method="POST" action="{{ route('profile.update') }}" class="space-y-4">
        @csrf
        @method('PUT')
        <div>
            <label class="block text-xs font-medium text-zinc-700 mb-1">Nama Lengkap</label>
            <input type="text" name="name" value="{{ old('name', $user->name) }}" required class="w-full px-3 py-2 text-sm border border-zinc-300 rounded-md">
        </div>
        <div>
            <label class="block text-xs font-medium text-zinc-700 mb-1">Email</label>
            <input type="email" name="email" value="{{ old('email', $user->email) }}" required class="w-full px-3 py-2 text-sm border border-zinc-300 rounded-md">
        </div>
        <div>
            <label class="block text-xs font-medium text-zinc-700 mb-1">Nomor Telepon</label>
            <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" class="w-full px-3 py-2 text-sm border border-zinc-300 rounded-md">
        </div>
        <div class="pt-2 border-t border-zinc-200">
            <p class="text-xs text-zinc-500 mb-3">Kosongkan kata sandi jika tidak ingin mengubahnya.</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-medium text-zinc-700 mb-1">Kata Sandi Baru</label>
                    <input type="password" name="password" class="w-full px-3 py-2 text-sm border border-zinc-300 rounded-md">
                </div>
                <div>
                    <label class="block text-xs font-medium text-zinc-700 mb-1">Konfirmasi Kata Sandi</label>
                    <input type="password" name="password_confirmation" class="w-full px-3 py-2 text-sm border border-zinc-300 rounded-md">
                </div>
            </div>
        </div>
        <button type="submit" class="px-4 py-2 bg-[#0F766E] hover:bg-teal-800 text-white text-sm font-medium rounded-md">
            Simpan Perubahan
        </button>
    </form>
</div>
@endsection
