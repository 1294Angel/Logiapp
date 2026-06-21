<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name') }} — @yield('title', 'Dashboard')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-950 text-gray-100 font-sans antialiased min-h-screen" x-data>

    {{-- Navigation --}}
    <nav class="bg-gray-900 border-b border-white/10">
        <div class="max-w-4xl mx-auto px-4 sm:px-6">
            <div class="flex items-center justify-between h-14">
                {{-- Logo --}}
                <a href="{{ route('dashboard') }}" class="text-lg font-bold text-white tracking-tight">
                    {{ config('app.name') }}
                </a>

                {{-- Links --}}
                <div class="flex items-center gap-1">
                    <a href="{{ route('member.shows.index') }}"
                       class="{{ request()->routeIs('member.shows.*') ? 'px-3 py-2 text-sm font-medium text-white bg-white/10 rounded' : 'px-3 py-2 text-sm text-gray-400 hover:text-white hover:bg-white/5 rounded transition' }}">
                        Shows
                    </a>
                    <a href="{{ route('member.account.show') }}"
                       class="{{ request()->routeIs('member.account.*') ? 'px-3 py-2 text-sm font-medium text-white bg-white/10 rounded' : 'px-3 py-2 text-sm text-gray-400 hover:text-white hover:bg-white/5 rounded transition' }}">
                        My Account
                    </a>
                    @if(auth()->user()->can('access admin panel'))
                    <a href="{{ route('admin.dashboard') }}"
                       class="px-3 py-2 text-sm text-amber-400 hover:text-amber-300 hover:bg-white/5 rounded transition">
                        Admin Panel
                    </a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}" class="ml-2">
                        @csrf
                        <button type="submit"
                                class="px-3 py-2 text-sm text-gray-400 hover:text-white transition">
                            Sign out
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </nav>

    {{-- Flash messages --}}
    @if(session('success'))
    <div class="max-w-4xl mx-auto px-4 sm:px-6 mt-4">
        <div class="px-4 py-3 bg-green-900/50 border border-green-500/30 rounded-lg text-green-300 text-sm">
            {{ session('success') }}
        </div>
    </div>
    @endif
    @if(session('error'))
    <div class="max-w-4xl mx-auto px-4 sm:px-6 mt-4">
        <div class="px-4 py-3 bg-red-900/50 border border-red-500/30 rounded-lg text-red-300 text-sm">
            {{ session('error') }}
        </div>
    </div>
    @endif
    @if(session('info'))
    <div class="max-w-4xl mx-auto px-4 sm:px-6 mt-4">
        <div class="px-4 py-3 bg-blue-900/50 border border-blue-500/30 rounded-lg text-blue-300 text-sm">
            {{ session('info') }}
        </div>
    </div>
    @endif

    {{-- Page content --}}
    <main class="max-w-4xl mx-auto px-4 sm:px-6 py-8">
        @yield('content')
    </main>

    <footer class="border-t border-white/5 mt-12 py-6">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 flex items-center justify-between">
            <p class="text-xs text-gray-600">{{ config('app.name') }}</p>
            <a href="{{ route('privacy') }}" class="text-xs text-gray-600 hover:text-amber-500 transition">Privacy Notice</a>
        </div>
    </footer>

</body>
</html>
