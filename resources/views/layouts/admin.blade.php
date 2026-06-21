<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name') }} Admin — @yield('title', 'Dashboard')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="bg-gray-100 font-sans antialiased" x-data>

<div class="flex h-screen overflow-hidden">

    {{-- Sidebar --}}
    <aside class="w-64 bg-gray-900 text-gray-100 flex flex-col flex-shrink-0">
        {{-- Logo --}}
        <div class="h-16 flex items-center px-6 border-b border-gray-700">
            <a href="{{ route('admin.dashboard') }}" class="text-xl font-bold text-white tracking-tight">
                {{ config('app.name') }}
                <span class="text-xs font-normal text-gray-400 ml-1">Admin</span>
            </a>
        </div>

        {{-- Navigation --}}
        <nav class="flex-1 px-4 py-6 space-y-1 overflow-y-auto">

            @php
                $currentRoute = request()->route()->getName();
                $navItem = function(string $label, string $route, string $icon, bool $show = true) use ($currentRoute) {
                    if (!$show) return;
                    $active = str_starts_with($currentRoute, $route);
                    $classes = $active
                        ? 'flex items-center gap-3 px-3 py-2 rounded text-white bg-gray-700 font-medium text-sm'
                        : 'flex items-center gap-3 px-3 py-2 rounded text-gray-400 hover:bg-gray-800 hover:text-white text-sm transition';
                    echo "<a href=\"".route($route)."\" class=\"{$classes}\"><span>{$icon}</span>{$label}</a>";
                };
            @endphp

            <a href="{{ route('admin.dashboard') }}"
               class="{{ str_starts_with($currentRoute ?? '', 'admin.dashboard') ? 'flex items-center gap-3 px-3 py-2 rounded text-white bg-gray-700 font-medium text-sm' : 'flex items-center gap-3 px-3 py-2 rounded text-gray-400 hover:bg-gray-800 hover:text-white text-sm transition' }}">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                Dashboard
            </a>

            @can('view users')
            <a href="{{ route('admin.users.index') }}"
               class="{{ str_starts_with($currentRoute ?? '', 'admin.users') ? 'flex items-center gap-3 px-3 py-2 rounded text-white bg-gray-700 font-medium text-sm' : 'flex items-center gap-3 px-3 py-2 rounded text-gray-400 hover:bg-gray-800 hover:text-white text-sm transition' }}">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                Users
            </a>
            @endcan

            @can('view groups')
            <a href="{{ route('admin.groups.index') }}"
               class="{{ str_starts_with($currentRoute ?? '', 'admin.groups') ? 'flex items-center gap-3 px-3 py-2 rounded text-white bg-gray-700 font-medium text-sm' : 'flex items-center gap-3 px-3 py-2 rounded text-gray-400 hover:bg-gray-800 hover:text-white text-sm transition' }}">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                Groups
            </a>
            @endcan

            @can('view shows')
            <a href="{{ route('admin.shows.index') }}"
               class="{{ str_starts_with($currentRoute ?? '', 'admin.shows') ? 'flex items-center gap-3 px-3 py-2 rounded text-white bg-gray-700 font-medium text-sm' : 'flex items-center gap-3 px-3 py-2 rounded text-gray-400 hover:bg-gray-800 hover:text-white text-sm transition' }}">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                Shows
            </a>
            @endcan

            @can('assign roles')
            <a href="{{ route('admin.roles.index') }}"
               class="{{ str_starts_with($currentRoute ?? '', 'admin.roles') ? 'flex items-center gap-3 px-3 py-2 rounded text-white bg-gray-700 font-medium text-sm' : 'flex items-center gap-3 px-3 py-2 rounded text-gray-400 hover:bg-gray-800 hover:text-white text-sm transition' }}">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                Roles & Permissions
            </a>
            @endcan

            @can('view logistics')
            <a href="{{ route('admin.logistics.index') }}"
               class="flex items-center gap-3 px-3 py-2 rounded text-sm transition {{ request()->routeIs('admin.logistics*') ? 'bg-amber-50 text-amber-700 font-medium' : 'text-gray-600 hover:bg-gray-50' }}">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/></svg>
                Logistics
            </a>
            @endcan

            @can('assign roles')
            <a href="{{ route('admin.settings.index') }}"
               class="{{ str_starts_with($currentRoute ?? '', 'admin.settings') ? 'flex items-center gap-3 px-3 py-2 rounded text-white bg-gray-700 font-medium text-sm' : 'flex items-center gap-3 px-3 py-2 rounded text-gray-400 hover:bg-gray-800 hover:text-white text-sm transition' }}">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                Settings
            </a>
            @endcan

            @can('assign roles')
            <a href="{{ route('admin.audit-log.index') }}"
               class="{{ str_starts_with($currentRoute ?? '', 'admin.audit-log') ? 'flex items-center gap-3 px-3 py-2 rounded text-white bg-gray-700 font-medium text-sm' : 'flex items-center gap-3 px-3 py-2 rounded text-gray-400 hover:bg-gray-800 hover:text-white text-sm transition' }}">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
                Audit Log
            </a>
            @endcan

            @can('manage regions')
            <div class="pt-3 mt-3 border-t border-gray-700">
                <p class="px-3 text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1">Super Admin</p>

                <a href="{{ route('admin.regions.index') }}"
                   class="{{ str_starts_with($currentRoute ?? '', 'admin.regions') ? 'flex items-center gap-3 px-3 py-2 rounded text-white bg-gray-700 font-medium text-sm' : 'flex items-center gap-3 px-3 py-2 rounded text-gray-400 hover:bg-gray-800 hover:text-white text-sm transition' }}">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    Regions
                </a>

                <a href="{{ route('admin.provisioning.index') }}"
                   class="{{ str_starts_with($currentRoute ?? '', 'admin.provisioning') ? 'flex items-center gap-3 px-3 py-2 rounded text-white bg-gray-700 font-medium text-sm' : 'flex items-center gap-3 px-3 py-2 rounded text-gray-400 hover:bg-gray-800 hover:text-white text-sm transition' }}">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/></svg>
                    Provisioning
                </a>
            </div>
            @endcan

        </nav>

        {{-- User info at bottom --}}
        <div class="border-t border-gray-700 px-4 py-4">
            <div class="text-sm text-gray-300 font-medium">{{ auth()->user()->name }}</div>
            <div class="text-xs text-gray-500">{{ auth()->user()->roles->pluck('name')->join(', ') }}</div>
        </div>
    </aside>

    {{-- Main content --}}
    <div class="flex-1 flex flex-col overflow-hidden">

        {{-- Header --}}
        <header class="h-16 bg-white border-b border-gray-200 flex items-center justify-between px-6 flex-shrink-0">
            <h1 class="text-lg font-semibold text-gray-800">@yield('title', 'Dashboard')</h1>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="text-sm text-gray-500 hover:text-gray-900 transition">Sign out</button>
            </form>
        </header>

        {{-- Flash messages --}}
        @if(session('success'))
        <div class="mx-6 mt-4 px-4 py-3 bg-green-50 border border-green-200 rounded text-green-800 text-sm">
            {{ session('success') }}
        </div>
        @endif
        @if(session('error'))
        <div class="mx-6 mt-4 px-4 py-3 bg-red-50 border border-red-200 rounded text-red-800 text-sm">
            {{ session('error') }}
        </div>
        @endif
        @if(session('warning'))
        <div class="mx-6 mt-4 px-4 py-3 bg-yellow-50 border border-yellow-200 rounded text-yellow-800 text-sm">
            {{ session('warning') }}
        </div>
        @endif

        {{-- Page content --}}
        <main class="flex-1 overflow-y-auto p-6">
            {{ $slot ?? '' }}
            @yield('content')
        </main>

    </div>
</div>

@livewireScripts
</body>
</html>
