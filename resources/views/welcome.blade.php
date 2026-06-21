<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>LogiApp — Reenactment Logistics</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap');
        body { font-family: 'Inter', sans-serif; }
        .grain {
            position: fixed; inset: 0; pointer-events: none; z-index: 0;
            background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 256 256' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='noise'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23noise)' opacity='0.04'/%3E%3C/svg%3E");
            opacity: 0.4;
        }
        .glow { background: radial-gradient(ellipse 80% 50% at 50% -10%, rgba(245,158,11,0.15), transparent); }
        .card-hover { transition: transform 0.2s, border-color 0.2s, box-shadow 0.2s; }
        .card-hover:hover { transform: translateY(-2px); box-shadow: 0 0 0 1px rgba(245,158,11,0.3), 0 8px 32px rgba(0,0,0,0.4); }
        .badge-glow { box-shadow: 0 0 12px rgba(245,158,11,0.3); }
    </style>
</head>
<body class="antialiased bg-gray-950 text-white overflow-x-hidden">
<div class="grain"></div>

{{-- Nav --}}
<nav class="fixed top-0 inset-x-0 z-50 border-b border-white/5 bg-gray-950/70 backdrop-blur-xl">
    <div class="max-w-6xl mx-auto px-6 h-16 flex items-center justify-between">
        <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-lg bg-amber-500 flex items-center justify-center">
                <svg class="w-4 h-4 text-gray-950" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                </svg>
            </div>
            <span class="font-bold text-base tracking-tight">LogiApp</span>
        </div>
        <div class="flex items-center gap-3">
            @auth
                @php $dest = auth()->user()->can('access admin panel') ? route('admin.dashboard') : route('dashboard'); @endphp
                <a href="{{ $dest }}" class="text-sm font-medium text-white bg-amber-500 hover:bg-amber-400 px-4 py-2 rounded-lg transition">Dashboard →</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="text-sm text-gray-400 hover:text-white transition font-medium">Sign out</button>
                </form>
            @else
                <a href="{{ route('login') }}" class="text-sm text-gray-400 hover:text-white transition font-medium">Sign in</a>
                <a href="{{ route('register') }}" class="text-sm bg-white/10 hover:bg-white/15 border border-white/10 text-white font-medium px-4 py-2 rounded-lg transition">Register</a>
            @endauth
        </div>
    </div>
</nav>

{{-- Hero --}}
<section class="relative glow min-h-screen flex flex-col items-center justify-center px-6 pt-16 text-center">
    <div class="relative z-10 max-w-5xl mx-auto">

        <div class="inline-flex items-center gap-2 border border-amber-500/30 bg-amber-500/10 text-amber-400 text-xs font-semibold px-4 py-2 rounded-full mb-10 badge-glow uppercase tracking-widest">
            <span class="w-1.5 h-1.5 rounded-full bg-amber-400 animate-pulse"></span>
            Reenactment Group Logistics
        </div>

        <h1 class="text-6xl sm:text-8xl font-black tracking-tighter leading-none mb-6">
            <span class="block text-white">Get your group</span>
            <span class="block bg-gradient-to-r from-amber-400 via-amber-500 to-orange-500 bg-clip-text text-transparent">to the show.</span>
        </h1>

        <p class="text-xl text-gray-400 max-w-2xl mx-auto leading-relaxed mb-12 font-light">
            Auto-sort drivers and passengers, split fuel costs fairly, and manage every show across all your groups — without the spreadsheets.
        </p>

        <div class="flex flex-wrap items-center justify-center gap-4 mb-20">
            @auth
                <a href="{{ $dest }}" class="group inline-flex items-center gap-2 px-8 py-4 bg-amber-500 hover:bg-amber-400 text-gray-950 font-bold rounded-xl transition text-base">
                    Go to Dashboard
                    <svg class="w-4 h-4 group-hover:translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            @else
                <a href="{{ route('login') }}" class="group inline-flex items-center gap-2 px-8 py-4 bg-amber-500 hover:bg-amber-400 text-gray-950 font-bold rounded-xl transition text-base">
                    Sign in to your group
                    <svg class="w-4 h-4 group-hover:translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
                <a href="#how" class="inline-flex items-center gap-2 px-8 py-4 bg-white/5 hover:bg-white/10 border border-white/10 text-white font-medium rounded-xl transition text-base">
                    How it works
                </a>
            @endauth
        </div>

        {{-- Stats --}}
        <div class="grid grid-cols-3 gap-px bg-white/5 rounded-2xl overflow-hidden max-w-lg mx-auto border border-white/5">
            @foreach([['Auto-sorted', 'Car assignments'], ['Fair split', 'Fuel costs'], ['Full privacy', 'Block lists']] as $stat)
            <div class="bg-gray-950 px-6 py-5">
                <div class="text-lg font-bold text-amber-500">{{ $stat[0] }}</div>
                <div class="text-xs text-gray-500 mt-0.5">{{ $stat[1] }}</div>
            </div>
            @endforeach
        </div>
    </div>

    {{-- Scroll arrow --}}
    <div class="absolute bottom-10 left-1/2 -translate-x-1/2 text-gray-700 animate-bounce">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
    </div>
</section>

{{-- How it works --}}
<section id="how" class="py-32 px-6">
    <div class="max-w-6xl mx-auto">

        <div class="text-center mb-20">
            <p class="text-amber-500 text-sm font-semibold uppercase tracking-widest mb-3">The process</p>
            <h2 class="text-4xl font-black tracking-tight">From sign-up to show day</h2>
        </div>

        <div class="relative">
            {{-- Connecting line --}}
            <div class="hidden lg:block absolute top-8 left-[calc(16.67%-1px)] right-[calc(16.67%-1px)] h-px bg-gradient-to-r from-transparent via-amber-500/30 to-transparent"></div>

            <div class="grid grid-cols-1 lg:grid-cols-4 gap-8">
                @php $steps = [
                    ['01', 'Admin creates a show', 'Set dates, location, which groups are invited and whether to auto-enrol.'],
                    ['02', 'Members sign up', 'Driver or passenger. Passengers pick their saved pickup location for this show.'],
                    ['03', 'Auto-sort runs', 'One week out, the engine assigns passengers to drivers to minimise total fuel cost.'],
                    ['04', 'Everyone notified', 'Each member gets their assignment, cost share, and pickup confirmation.'],
                ]; @endphp
                @foreach($steps as $step)
                <div class="relative">
                    <div class="w-16 h-16 rounded-2xl bg-gray-900 border border-white/10 flex items-center justify-center mb-6 text-2xl font-black text-amber-500">
                        {{ $step[0] }}
                    </div>
                    <h3 class="font-bold text-white mb-2 text-lg">{{ $step[1] }}</h3>
                    <p class="text-gray-400 text-sm leading-relaxed">{{ $step[2] }}</p>
                </div>
                @endforeach
            </div>
        </div>
    </div>
</section>

{{-- Features --}}
<section class="py-24 px-6 bg-gray-900/30 border-y border-white/5">
    <div class="max-w-6xl mx-auto">

        <div class="text-center mb-16">
            <p class="text-amber-500 text-sm font-semibold uppercase tracking-widest mb-3">Features</p>
            <h2 class="text-4xl font-black tracking-tight">Built for the way groups actually work</h2>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @php $features = [
                ['path' => 'M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7', 'title' => 'Smart Car Sort', 'desc' => 'Queued job runs 7 days before each show. Minimises total fuel, respects driver detour limits, honours block lists silently.', 'tag' => 'Automated'],
                ['path' => 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z', 'title' => 'Fuel Cost Engine', 'desc' => 'Google Maps routes from driver start → each pickup → venue → home. Split equally including driver, with per-person cost shown.', 'tag' => 'Google Maps'],
                ['path' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z', 'title' => 'Complete Group Isolation', 'desc' => 'Stoke, Derby, Birmingham — each group\'s drivers, passengers and costs are 100% separate. No cross-group sharing.', 'tag' => 'Privacy'],
                ['path' => 'M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636', 'title' => 'Silent Block Lists', 'desc' => 'Drivers can block passengers. It\'s hard-enforced during sort. The blocked person never sees they\'re blocked — anywhere.', 'tag' => 'Privacy'],
                ['path' => 'M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z', 'title' => 'Notification System', 'desc' => 'Email alerts for sort completion, pickup confirmation, sort failures, and manual intervention — all role-aware.', 'tag' => 'Mailgun'],
                ['path' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2', 'title' => 'Full Audit Trail', 'desc' => 'Every admin action logged with who, what, when, old values and new. Read-only audit log with inline diff expansion.', 'tag' => 'Admin'],
            ]; @endphp

            @foreach($features as $f)
            <div class="card-hover bg-gray-900/60 border border-white/5 rounded-2xl p-6">
                <div class="flex items-start justify-between mb-4">
                    <div class="w-10 h-10 rounded-xl bg-amber-500/10 flex items-center justify-center">
                        <svg class="w-5 h-5 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="{{ $f['path'] }}"/>
                        </svg>
                    </div>
                    <span class="text-xs text-gray-600 border border-white/5 bg-white/5 px-2 py-0.5 rounded-full">{{ $f['tag'] }}</span>
                </div>
                <h3 class="font-bold text-white mb-2">{{ $f['title'] }}</h3>
                <p class="text-sm text-gray-500 leading-relaxed">{{ $f['desc'] }}</p>
            </div>
            @endforeach
        </div>
    </div>
</section>

{{-- Groups section --}}
<section class="py-32 px-6">
    <div class="max-w-4xl mx-auto text-center">
        <p class="text-amber-500 text-sm font-semibold uppercase tracking-widest mb-3">Multi-group</p>
        <h2 class="text-4xl font-black tracking-tight mb-6">One platform, every chapter</h2>
        <p class="text-gray-400 text-lg leading-relaxed mb-16 max-w-2xl mx-auto">
            Each group — Stoke, Derby, Birmingham — operates completely independently. Group admins (Reeves) manage their own members, shows, and sort results.
        </p>

        <div class="grid grid-cols-3 gap-4 max-w-md mx-auto mb-16">
            @foreach(['Stoke', 'Derby', 'Birmingham'] as $i => $group)
            <div class="bg-gray-900 border border-white/5 rounded-2xl py-6 px-4 card-hover">
                <div class="w-10 h-10 rounded-full bg-amber-500/20 border border-amber-500/30 flex items-center justify-center mx-auto mb-3 text-amber-400 font-black text-sm">
                    {{ substr($group, 0, 1) }}
                </div>
                <div class="text-sm font-semibold text-white">{{ $group }}</div>
            </div>
            @endforeach
        </div>

        @guest
        <a href="{{ route('login') }}" class="group inline-flex items-center gap-2 px-8 py-4 bg-amber-500 hover:bg-amber-400 text-gray-950 font-bold rounded-xl transition">
            Sign in to your group
            <svg class="w-4 h-4 group-hover:translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
        </a>
        @endguest
    </div>
</section>

{{-- Footer --}}
<footer class="border-t border-white/5 py-10 px-6">
    <div class="max-w-6xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-4">
        <div class="flex items-center gap-2">
            <div class="w-6 h-6 rounded bg-amber-500 flex items-center justify-center">
                <svg class="w-3 h-3 text-gray-950" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                </svg>
            </div>
            <span class="text-sm font-semibold text-white">LogiApp</span>
        </div>
        <p class="text-xs text-gray-600">&copy; {{ date('Y') }} LogiApp — Reenactment Logistics Platform</p>
        @guest
        <a href="{{ route('login') }}" class="text-xs text-gray-500 hover:text-amber-500 transition">Sign in →</a>
        @endguest
    </div>
</footer>

</body>
</html>
