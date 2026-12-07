<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Masuk — Temu Acara ERP')</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif
</head>
<body class="bg-[#F8F9FA] text-[#18181B] antialiased min-h-screen flex items-center justify-center p-4">
<div class="w-full max-w-md bg-white border border-zinc-200 rounded-md p-6">
    <div class="flex items-center gap-2.5 mb-6">
        <span class="w-8 h-8 rounded bg-[#0F766E] text-white font-mono text-xs font-semibold flex items-center justify-center">TA</span>
        <div>
            <h1 class="text-base font-semibold text-zinc-900">Temu Acara</h1>
            <p class="text-xs text-zinc-500">Sistem Operasional Event Organizer</p>
        </div>
    </div>

    @if (session('status'))
        <div class="mb-4 p-3 rounded bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-4 p-3 rounded bg-rose-50 border border-rose-200 text-rose-800 text-xs">
            <ul class="list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @yield('content')
</div>
</body>
</html>
