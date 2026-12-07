<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Temu Acara ERP')</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="bg-[#F8F9FA] text-[#18181B] antialiased min-h-screen" x-data="{ sidebarOpen: false }">
@php
    $user = auth()->user();
    $unreadCount = $user ? $user->unreadNotifications()->count() : 0;
@endphp
<div class="min-h-screen flex">
    <!-- Mobile backdrop -->
    <div x-show="sidebarOpen" @click="sidebarOpen = false" class="fixed inset-0 bg-zinc-900/40 z-30 lg:hidden" style="display: none;"></div>

    <!-- Sidebar -->
    <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'" class="fixed inset-y-0 left-0 z-40 w-64 bg-white border-r border-zinc-200 flex flex-col transition-transform duration-150 lg:translate-x-0 lg:static lg:inset-auto">
        <div class="h-14 px-5 flex items-center border-b border-zinc-200">
            <a href="{{ route('dashboard') }}" class="font-semibold text-sm tracking-tight text-zinc-900">
                Temu Acara
            </a>
        </div>

        <nav class="flex-1 px-3 py-4 space-y-1 overflow-y-auto text-sm">
            <a href="{{ route('dashboard') }}" class="flex items-center justify-between px-3 py-2 rounded-md {{ request()->routeIs('dashboard') ? 'bg-teal-50 text-[#0F766E] font-medium' : 'text-zinc-700 hover:bg-zinc-100' }}">
                <span>Dashboard</span>
            </a>

            @if (!$user->isVendor())
                <a href="{{ route('catalog.index') }}" class="flex items-center justify-between px-3 py-2 rounded-md {{ request()->routeIs('catalog.*') ? 'bg-teal-50 text-[#0F766E] font-medium' : 'text-zinc-700 hover:bg-zinc-100' }}">
                    <span>Katalog Layanan</span>
                </a>
                <a href="{{ route('orders.index') }}" class="flex items-center justify-between px-3 py-2 rounded-md {{ request()->routeIs('orders.*') ? 'bg-teal-50 text-[#0F766E] font-medium' : 'text-zinc-700 hover:bg-zinc-100' }}">
                    <span>Orders</span>
                </a>
                <a href="{{ route('quotations.index') }}" class="flex items-center justify-between px-3 py-2 rounded-md {{ request()->routeIs('quotations.*') ? 'bg-teal-50 text-[#0F766E] font-medium' : 'text-zinc-700 hover:bg-zinc-100' }}">
                    <span>Quotations</span>
                </a>
                <a href="{{ route('agreements.index') }}" class="flex items-center justify-between px-3 py-2 rounded-md {{ request()->routeIs('agreements.*') ? 'bg-teal-50 text-[#0F766E] font-medium' : 'text-zinc-700 hover:bg-zinc-100' }}">
                    <span>Agreements</span>
                </a>
            @endif

            <a href="{{ route('projects.index') }}" class="flex items-center justify-between px-3 py-2 rounded-md {{ request()->routeIs('projects.*') ? 'bg-teal-50 text-[#0F766E] font-medium' : 'text-zinc-700 hover:bg-zinc-100' }}">
                <span>Projects</span>
            </a>

            @if ($user->isInternalStaff() || $user->isVendor())
                <a href="{{ route('tasks.index') }}" class="flex items-center justify-between px-3 py-2 rounded-md {{ request()->routeIs('tasks.*') ? 'bg-teal-50 text-[#0F766E] font-medium' : 'text-zinc-700 hover:bg-zinc-100' }}">
                    <span>Tasks</span>
                </a>
                <a href="{{ route('vendors.index') }}" class="flex items-center justify-between px-3 py-2 rounded-md {{ request()->routeIs('vendors.*') ? 'bg-teal-50 text-[#0F766E] font-medium' : 'text-zinc-700 hover:bg-zinc-100' }}">
                    <span>Vendors</span>
                </a>
            @endif

            @if (!$user->isVendor() && ($user->isCustomer() || $user->hasAnyRole(['super_admin', 'finance', 'admin_sales', 'operations_manager'])))
                <a href="{{ route('invoices.index') }}" class="flex items-center justify-between px-3 py-2 rounded-md {{ request()->routeIs('invoices.*') ? 'bg-teal-50 text-[#0F766E] font-medium' : 'text-zinc-700 hover:bg-zinc-100' }}">
                    <span>Finance & Invoices</span>
                </a>
            @endif

            @if (!$user->isVendor())
                <a href="{{ route('reviews.index') }}" class="flex items-center justify-between px-3 py-2 rounded-md {{ request()->routeIs('reviews.*') ? 'bg-teal-50 text-[#0F766E] font-medium' : 'text-zinc-700 hover:bg-zinc-100' }}">
                    <span>Reviews</span>
                </a>
            @endif

            @if ($user->hasAnyRole(['super_admin', 'operations_manager']))
                <div class="pt-3 mt-3 border-t border-zinc-200">
                    <p class="px-3 pb-1 text-[11px] font-medium uppercase tracking-wider text-zinc-400">Administrasi</p>
                    @if ($user->hasRole('super_admin'))
                        <a href="{{ route('users.index') }}" class="flex items-center justify-between px-3 py-2 rounded-md {{ request()->routeIs('users.*') ? 'bg-teal-50 text-[#0F766E] font-medium' : 'text-zinc-700 hover:bg-zinc-100' }}">
                            <span>Manajemen Akun</span>
                        </a>
                    @endif
                    <a href="{{ route('audit.index') }}" class="flex items-center justify-between px-3 py-2 rounded-md {{ request()->routeIs('audit.*') ? 'bg-teal-50 text-[#0F766E] font-medium' : 'text-zinc-700 hover:bg-zinc-100' }}">
                        <span>Audit Trail</span>
                    </a>
                </div>
            @endif
        </nav>

        <div class="p-3 border-t border-zinc-200 text-xs">
            <div class="px-2 py-1.5">
                <p class="font-medium text-zinc-900 truncate">{{ $user->name }}</p>
                <p class="text-zinc-500 truncate">{{ $user->primaryRoleLabel() }}</p>
            </div>
        </div>
    </aside>

    <!-- Main area -->
    <div class="flex-1 flex flex-col min-w-0">
        <!-- Topbar -->
        <header class="h-14 bg-white border-b border-zinc-200 px-4 lg:px-6 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3 min-w-0">
                <button @click="sidebarOpen = !sidebarOpen" type="button" class="lg:hidden p-1.5 rounded border border-zinc-200 text-zinc-600 hover:bg-zinc-100">
                    Menu
                </button>
                <div class="text-xs text-zinc-500 truncate">
                    @yield('breadcrumb', 'Dashboard')
                </div>
            </div>

            <div class="flex items-center gap-3">
                <a href="{{ route('notifications.index') }}" class="relative px-2.5 py-1.5 text-xs font-medium text-zinc-700 border border-zinc-200 rounded-md hover:bg-zinc-50">
                    Notifikasi
                    @if ($unreadCount > 0)
                        <span class="ml-1 inline-flex items-center justify-center px-1.5 py-0.5 text-[10px] font-mono bg-[#0F766E] text-white rounded-full">{{ $unreadCount }}</span>
                    @endif
                </a>
                <a href="{{ route('profile.edit') }}" class="px-2.5 py-1.5 text-xs font-medium text-zinc-700 border border-zinc-200 rounded-md hover:bg-zinc-50">
                    Profil
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="px-2.5 py-1.5 text-xs font-medium text-zinc-700 border border-zinc-200 rounded-md hover:bg-zinc-50">
                        Keluar
                    </button>
                </form>
            </div>
        </header>

        <!-- Page Content -->
        <main class="flex-1 p-4 lg:p-6 max-w-7xl w-full mx-auto space-y-5">
            @if (session('success'))
                <div class="p-3 rounded-md bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="p-3 rounded-md bg-rose-50 border border-rose-200 text-rose-800 text-sm">
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>

        <footer class="border-t border-zinc-200 bg-white px-4 lg:px-6 py-3 text-xs text-zinc-500 flex flex-col sm:flex-row items-center justify-between gap-2">
            <span>&copy; {{ date('Y') }} Temu Acara. Sistem Operasional Event Organizer.</span>
            <span class="font-mono text-[11px] text-zinc-400">PostgreSQL · Modular Monolith</span>
        </footer>
    </div>
</div>
</body>
</html>
