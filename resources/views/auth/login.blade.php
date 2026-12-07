@extends('layouts.guest')

@section('content')
<form method="POST" action="{{ url('/login') }}" class="space-y-4">
    @csrf
    <div>
        <label class="block text-xs font-medium text-zinc-700 mb-1">Email</label>
        <input type="email" name="email" value="{{ old('email') }}" required autofocus class="w-full px-3 py-2 text-sm border border-zinc-300 rounded-md focus:outline-none focus:border-[#0F766E]">
    </div>
    <div>
        <label class="block text-xs font-medium text-zinc-700 mb-1">Kata Sandi</label>
        <input type="password" name="password" required class="w-full px-3 py-2 text-sm border border-zinc-300 rounded-md focus:outline-none focus:border-[#0F766E]">
    </div>
    <div class="flex items-center justify-between text-xs">
        <label class="flex items-center gap-1.5 text-zinc-600">
            <input type="checkbox" name="remember" class="rounded border-zinc-300">
            Ingat saya
        </label>
        <a href="{{ route('password.request') }}" class="text-[#0F766E] hover:underline">Lupa kata sandi?</a>
    </div>
    <button type="submit" class="w-full py-2 px-4 bg-[#0F766E] hover:bg-teal-800 text-white text-sm font-medium rounded-md">
        Masuk
    </button>
</form>

<p class="mt-5 text-xs text-center text-zinc-500">
    Belum punya akun pelanggan? <a href="{{ route('register') }}" class="text-[#0F766E] font-medium hover:underline">Daftar di sini</a>
</p>
@endsection
