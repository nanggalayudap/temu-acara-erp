@extends('layouts.guest')

@section('title', 'Reset Kata Sandi — Temu Acara ERP')

@section('content')
<form method="POST" action="{{ route('password.email') }}" class="space-y-4">
    @csrf
    <div>
        <label class="block text-xs font-medium text-zinc-700 mb-1">Email Terdaftar</label>
        <input type="email" name="email" value="{{ old('email') }}" required class="w-full px-3 py-2 text-sm border border-zinc-300 rounded-md focus:outline-none focus:border-[#0F766E]">
    </div>
    <button type="submit" class="w-full py-2 px-4 bg-[#0F766E] hover:bg-teal-800 text-white text-sm font-medium rounded-md">
        Kirim Tautan Reset
    </button>
</form>
<p class="mt-4 text-xs text-center">
    <a href="{{ route('login') }}" class="text-zinc-600 hover:underline">Kembali ke halaman masuk</a>
</p>
@endsection
