@extends('layouts.guest')

@section('title', 'Daftar Pelanggan — Temu Acara ERP')

@section('content')
<form method="POST" action="{{ url('/register') }}" class="space-y-3.5">
    @csrf
    <div>
        <label class="block text-xs font-medium text-zinc-700 mb-1">Nama Lengkap</label>
        <input type="text" name="name" value="{{ old('name') }}" required class="w-full px-3 py-2 text-sm border border-zinc-300 rounded-md focus:outline-none focus:border-[#0F766E]">
    </div>
    <div>
        <label class="block text-xs font-medium text-zinc-700 mb-1">Email</label>
        <input type="email" name="email" value="{{ old('email') }}" required class="w-full px-3 py-2 text-sm border border-zinc-300 rounded-md focus:outline-none focus:border-[#0F766E]">
    </div>
    <div>
        <label class="block text-xs font-medium text-zinc-700 mb-1">Nomor Telepon</label>
        <input type="text" name="phone" value="{{ old('phone') }}" class="w-full px-3 py-2 text-sm border border-zinc-300 rounded-md focus:outline-none focus:border-[#0F766E]">
    </div>
    <div>
        <label class="block text-xs font-medium text-zinc-700 mb-1">Kata Sandi</label>
        <input type="password" name="password" required class="w-full px-3 py-2 text-sm border border-zinc-300 rounded-md focus:outline-none focus:border-[#0F766E]">
    </div>
    <div>
        <label class="block text-xs font-medium text-zinc-700 mb-1">Konfirmasi Kata Sandi</label>
        <input type="password" name="password_confirmation" required class="w-full px-3 py-2 text-sm border border-zinc-300 rounded-md focus:outline-none focus:border-[#0F766E]">
    </div>
    <button type="submit" class="w-full py-2 px-4 bg-[#0F766E] hover:bg-teal-800 text-white text-sm font-medium rounded-md">
        Daftar Akun Pelanggan
    </button>
</form>

<p class="mt-5 text-xs text-center text-zinc-500">
    Sudah punya akun? <a href="{{ route('login') }}" class="text-[#0F766E] font-medium hover:underline">Masuk</a>
</p>
@endsection
