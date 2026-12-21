<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"
    x-data="{
        darkMode: localStorage.getItem('erp-theme') === 'dark',
        sidebarOpen: false
    }"
    x-init="$watch('darkMode', value => localStorage.setItem('erp-theme', value ? 'dark' : 'light'))"
    :class="{ 'dark': darkMode }">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Dashboard') - ERP</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles

    <style>
        [x-cloak] {
            display: none !important;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            -webkit-font-smoothing: antialiased;
        }
    </style>
</head>

<body class="font-sans antialiased bg-slate-100 dark:bg-slate-950 text-slate-800 dark:text-slate-100">

    <div class="min-h-screen flex">

        <!-- DESKTOP SIDEBAR -->
        <aside class="hidden lg:flex w-64 shrink-0 bg-slate-950 text-slate-300 flex-col border-r border-slate-800">

            <div class="h-20 flex items-center px-6 border-b border-slate-800 shrink-0">
                <div class="w-10 h-10 rounded-xl bg-blue-600 flex items-center justify-center shadow-lg shadow-blue-600/30">
                    <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 3L3 8l9 5 9-5-9-5zM3 12l9 5 9-5M3 16l9 5 9-5" />
                    </svg>
                </div>

                <div class="ml-3">
                    <h2 class="text-2xl font-bold tracking-wide text-white">ERP</h2>
                    <p class="text-[10px] uppercase tracking-[2px] text-slate-500">Enterprise ERP</p>
                </div>
            </div>

            <nav class="flex-1 px-4 py-6 space-y-2 overflow-y-auto">

                <a href="{{ route('dashboard') }}"
                    class="group flex items-center gap-3 px-4 py-3 rounded-xl transition-all duration-300
                    {{ request()->routeIs('dashboard') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/20' : 'hover:bg-slate-800 hover:text-white' }}">

                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                            d="M3 13h8V3H3v10zm10 8h8V11h-8v10zm0-12h8V3h-8v6zM3 21h8v-6H3v6z" />
                    </svg>

                    <span class="font-medium text-sm">Dashboard</span>
                </a>

                <div class="pt-7 pb-2 px-4">
                    <p class="text-[11px] font-bold uppercase tracking-[1.5px] text-slate-500">
                        Inventory Management
                    </p>
                </div>

                <!-- Products -->
                <a href="{{ route('products.index') }}"
                    class="group flex items-center gap-3 px-4 py-3 rounded-xl transition-all duration-300
                    {{ request()->routeIs('products.*') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/20' : 'hover:bg-slate-800 hover:text-white' }}">

                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                            d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                    </svg>

                    <span class="font-medium text-sm">Products</span>
                </a>

                <!-- Categories -->
                @can('categories.view')
                    <a href="{{ route('categories.index') }}"
                        class="group flex items-center gap-3 px-4 py-3 rounded-xl transition-all duration-300
                        {{ request()->routeIs('categories.*') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/20' : 'hover:bg-slate-800 hover:text-white' }}">

                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                d="M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z" />
                        </svg>

                        <span class="font-medium text-sm">Categories</span>
                    </a>
                @endcan

                <!-- Brands -->
                @can('brands.view')
                    <a href="{{ route('brands.index') }}"
                        class="group flex items-center gap-3 px-4 py-3 rounded-xl transition-all duration-300
                        {{ request()->routeIs('brands.*') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/20' : 'hover:bg-slate-800 hover:text-white' }}">

                        <svg class="w-5 h-5 shrink-0 text-blue-400 group-hover:text-white transition-colors duration-300"
                            fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M20 13l-7 7-10-10V3h7l10 10z" />
                        </svg>

                        <span class="font-medium text-sm">Brands</span>
                    </a>
                @endcan

                <!-- Units -->
                @can('units.view')
                    <a href="{{ route('units.index') }}"
                        class="group flex items-center gap-3 px-4 py-3 rounded-xl transition-all duration-300
                        {{ request()->routeIs('units.*') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/20' : 'hover:bg-slate-800 hover:text-white' }}">

                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                d="M4 7h16M4 12h16M4 17h16" />
                        </svg>

                        <span class="font-medium text-sm">Units</span>
                    </a>
                @endcan

                <div class="pt-7 pb-2 px-4">
                    <p class="text-[11px] font-bold uppercase tracking-[1.5px] text-slate-500">
                        Organization
                    </p>
                </div>

                <!-- Companies -->
                <a href="#"
                    class="group flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-slate-800 hover:text-white transition-all duration-300">

                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                            d="M3 21h18M5 21V7l8-4v18m0-12h6v12" />
                    </svg>

                    <span class="font-medium text-sm">Companies</span>
                </a>

                <!-- Branches -->
                <a href="#"
                    class="group flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-slate-800 hover:text-white transition-all duration-300">

                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                            d="M4 21V5l8-3 8 3v16M4 10h16M9 21v-6h6v6" />
                    </svg>

                    <span class="font-medium text-sm">Branches</span>
                </a>

                <!-- Warehouses -->
                <a href="#"
                    class="group flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-slate-800 hover:text-white transition-all duration-300">

                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                            d="M3 10l9-7 9 7v10H3V10zM3 10h18" />
                    </svg>

                    <span class="font-medium text-sm">Warehouses</span>
                </a>

            </nav>

            <div class="p-5 border-t border-slate-800 shrink-0">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-lg bg-slate-800 flex items-center justify-center text-blue-400">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                d="M12 8v4l3 2m6-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>

                    <div>
                        <p class="text-xs font-semibold text-white">ERP</p>
                        <p class="text-[10px] text-slate-500">Version 1.0</p>
                    </div>
                </div>
            </div>
        </aside>

        <!-- MOBILE SIDEBAR OVERLAY -->
        <div x-cloak x-show="sidebarOpen" x-transition.opacity.duration.300ms
            @click="sidebarOpen = false"
            class="fixed inset-0 z-40 bg-black/60 backdrop-blur-sm lg:hidden"></div>

        <!-- MOBILE SIDEBAR -->
        <aside x-cloak x-show="sidebarOpen"
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="-translate-x-full opacity-0"
            x-transition:enter-end="translate-x-0 opacity-100"
            x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="translate-x-0 opacity-100"
            x-transition:leave-end="-translate-x-full opacity-0"
            @keydown.escape.window="sidebarOpen = false"
            class="fixed inset-y-0 left-0 z-50 w-72 max-w-[85vw] bg-slate-950 text-slate-300 flex flex-col border-r border-slate-800 lg:hidden">

            <div class="h-20 flex items-center justify-between px-5 border-b border-slate-800 shrink-0">

                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-blue-600 flex items-center justify-center shadow-lg shadow-blue-600/30">
                        <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 3L3 8l9 5 9-5-9-5zM3 12l9 5 9-5M3 16l9 5 9-5" />
                        </svg>
                    </div>

                    <div>
                        <h2 class="text-2xl font-bold text-white">ERP</h2>
                        <p class="text-[10px] uppercase tracking-[2px] text-slate-500">Enterprise ERP</p>
                    </div>
                </div>

                <button type="button" @click="sidebarOpen = false"
                    class="p-2 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 transition"
                    aria-label="Close menu">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <nav class="flex-1 px-4 py-6 space-y-2 overflow-y-auto">

                <a href="{{ route('dashboard') }}" @click="sidebarOpen = false"
                    class="group flex items-center gap-3 px-4 py-3 rounded-xl transition-all duration-300
                    {{ request()->routeIs('dashboard') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/20' : 'hover:bg-slate-800 hover:text-white' }}">

                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                            d="M3 13h8V3H3v10zm10 8h8V11h-8v10zm0-12h8V3h-8v6zM3 21h8v-6H3v6z" />
                    </svg>

                    <span class="font-medium text-sm">Dashboard</span>
                </a>

                <div class="pt-7 pb-2 px-4">
                    <p class="text-[11px] font-bold uppercase tracking-[1.5px] text-slate-500">
                        Inventory Management
                    </p>
                </div>

                <!-- Products -->
                <a href="{{ route('products.index') }}" @click="sidebarOpen = false"
                    class="group flex items-center gap-3 px-4 py-3 rounded-xl transition-all duration-300
                    {{ request()->routeIs('products.*') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/20' : 'hover:bg-slate-800 hover:text-white' }}">

                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                            d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                    </svg>

                    <span class="font-medium text-sm">Products</span>
                </a>

                <!-- Categories -->
                @can('categories.view')
                    <a href="{{ route('categories.index') }}" @click="sidebarOpen = false"
                        class="group flex items-center gap-3 px-4 py-3 rounded-xl transition-all duration-300
                        {{ request()->routeIs('categories.*') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/20' : 'hover:bg-slate-800 hover:text-white' }}">

                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                d="M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z" />
                        </svg>

                        <span class="font-medium text-sm">Categories</span>
                    </a>
                @endcan

                <!-- Brands -->
                @can('brands.view')
                    <a href="{{ route('brands.index') }}" @click="sidebarOpen = false"
                        class="group flex items-center gap-3 px-4 py-3 rounded-xl transition-all duration-300
                        {{ request()->routeIs('brands.*') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/20' : 'hover:bg-slate-800 hover:text-white' }}">

                        <svg class="w-5 h-5 shrink-0 text-blue-400 group-hover:text-white transition-colors duration-300"
                            fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M20 13l-7 7-10-10V3h7l10 10z" />
                        </svg>

                        <span class="font-medium text-sm">Brands</span>
                    </a>
                @endcan

                <!-- Units -->
                @can('units.view')
                    <a href="{{ route('units.index') }}" @click="sidebarOpen = false"
                        class="group flex items-center gap-3 px-4 py-3 rounded-xl transition-all duration-300
                        {{ request()->routeIs('units.*') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/20' : 'hover:bg-slate-800 hover:text-white' }}">

                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                d="M4 7h16M4 12h16M4 17h16" />
                        </svg>

                        <span class="font-medium text-sm">Units</span>
                    </a>
                @endcan

                <div class="pt-7 pb-2 px-4">
                    <p class="text-[11px] font-bold uppercase tracking-[1.5px] text-slate-500">
                        Organization
                    </p>
                </div>

                <!-- Companies -->
                <a href="#"
                    class="group flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-slate-800 hover:text-white transition-all duration-300">

                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                            d="M3 21h18M5 21V7l8-4v18m0-12h6v12" />
                    </svg>

                    <span class="font-medium text-sm">Companies</span>
                </a>

                <!-- Branches -->
                <a href="#"
                    class="group flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-slate-800 hover:text-white transition-all duration-300">

                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                            d="M4 21V5l8-3 8 3v16M4 10h16" />
                    </svg>

                    <span class="font-medium text-sm">Branches</span>
                </a>

                <!-- Warehouses -->
                <a href="#"
                    class="group flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-slate-800 hover:text-white transition-all duration-300">

                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                            d="M3 10l9-7 9 7v10H3V10z" />
                    </svg>

                    <span class="font-medium text-sm">Warehouses</span>
                </a>

            </nav>

            <div class="p-5 border-t border-slate-800 shrink-0">
                <p class="text-xs font-semibold text-white">ERP</p>
                <p class="text-[10px] text-slate-500 mt-1">Version 1.0</p>
            </div>
        </aside>

        <!-- MAIN AREA -->
        <div class="flex-1 min-w-0 flex flex-col">

            <header class="h-16 shrink-0 bg-white dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between px-4 sm:px-6">

                <div class="flex items-center gap-3">

                    <button type="button" @click="sidebarOpen = true"
                        class="lg:hidden p-2 rounded-lg text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition"
                        aria-label="Open menu" title="Open menu">

                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>

                    <h1 class="font-semibold text-lg text-slate-800 dark:text-white">
                        @yield('page-heading', 'Dashboard')
                    </h1>
                </div>

                <div class="flex items-center gap-3 sm:gap-4">

                    <button type="button" @click="darkMode = !darkMode"
                        class="p-2 sm:px-3 sm:py-2 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-200 dark:hover:bg-slate-700 transition-all duration-300"
                        aria-label="Toggle theme" title="Toggle theme">

                        <svg x-show="darkMode" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <circle cx="12" cy="12" r="4" stroke-width="2" />
                            <path stroke-linecap="round" stroke-width="2"
                                d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42" />
                        </svg>

                        <svg x-show="!darkMode" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M20.5 14.5A8.5 8.5 0 019.5 3.5 8.5 8.5 0 1020.5 14.5z" />
                        </svg>
                    </button>

@php
    $currentUser = Auth::user();
    $employee = $currentUser->employee;
    $profilePhoto = $employee && $employee->photo
        ? \Illuminate\Support\Facades\Storage::disk('public')->url($employee->photo)
        : $currentUser->profile_photo_url;
    $isActive = ($employee->status ?? 'active') === 'active';
@endphp

<div x-data="{ profileOpen: false }" class="relative">
    <button type="button" @click="profileOpen = !profileOpen"
        class="flex items-center gap-2 rounded-xl px-2 py-1.5 hover:bg-slate-100 dark:hover:bg-slate-700 transition-all duration-300">

        <img src="{{ $profilePhoto }}" class="w-9 h-9 rounded-full object-cover">

        <span class="text-sm font-medium truncate max-w-28 sm:max-w-none text-slate-700 dark:text-slate-200">
            {{ $currentUser->name ?? 'Admin' }}
        </span>
    </button>

    <div x-cloak x-show="profileOpen"
        @click.outside="profileOpen = false"
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0 translate-y-2 scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
        x-transition:leave-end="opacity-0 translate-y-2 scale-95"
        class="absolute right-0 top-full mt-3 w-72 rounded-2xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 shadow-xl p-4 z-50">

        <div class="flex items-center gap-3">
            <img src="{{ $profilePhoto }}" class="w-14 h-14 rounded-full object-cover">

            <div class="min-w-0">
                <h3 class="font-bold text-slate-800 dark:text-white truncate">
                    {{ $currentUser->name }}
                </h3>

                <p class="text-xs text-slate-500 dark:text-slate-400">
                    {{ $currentUser->getRoleNames()->first() ?? 'User' }}
                </p>

                <div class="flex items-center gap-1.5 mt-1">
                    <span class="status-ripple {{ $isActive ? '' : 'inactive' }}">
                        <span></span>
                        <span></span>
                        <span class="status-ripple-dot"></span>
                    </span>

                    <span class="text-xs font-medium {{ $isActive ? 'text-green-600' : 'text-red-500' }}">
                        {{ ucfirst($employee->status ?? 'Active') }}
                    </span>
                </div>
            </div>
        </div>

        <div class="mt-4 border-t border-slate-200 dark:border-slate-700 pt-3 space-y-2 text-sm text-slate-600 dark:text-slate-300">
            <p class="truncate"><strong>Email:</strong> {{ $currentUser->email }}</p>
            <p><strong>Employee ID:</strong> {{ $employee->employee_id ?? 'Not set' }}</p>
            <p><strong>Phone:</strong> {{ $employee->phone ?? 'Not set' }}</p>
        </div>

        <form method="POST" action="{{ route('logout') }}" class="mt-4">
            @csrf
            <button type="submit"
                class="w-full rounded-xl bg-red-600 hover:bg-red-700 text-white py-2 text-sm font-semibold transition-all duration-300 hover:shadow-lg">
                Logout
            </button>
        </form>
    </div>
</div>
                </div>
            </header>

            <main class="flex-1 min-w-0 p-4 sm:p-6 lg:p-8">
                @yield('content')
            </main>
        </div>
    </div>

    @stack('modals')
    @livewireScripts

</body>
</html>
