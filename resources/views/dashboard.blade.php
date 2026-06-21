<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-lg text-white">Member Dashboard</h2>
    </x-slot>

    <div class="bg-gray-900 border border-white/10 rounded-2xl p-8 text-center">
        <div class="w-14 h-14 rounded-2xl bg-amber-500/10 border border-amber-500/20 flex items-center justify-center mx-auto mb-4">
            <svg class="w-7 h-7 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
            </svg>
        </div>
        <h3 class="text-xl font-bold text-white mb-1">Welcome back, {{ Auth::user()->name }}</h3>
        <p class="text-gray-400 text-sm mb-6">
            {{ Auth::user()->group?->name ?? 'No group assigned' }} &middot; {{ Auth::user()->roles->pluck('name')->join(', ') }}
        </p>
        <p class="text-gray-500 text-sm">Member show sign-ups and profile management coming in Stage 5.</p>
    </div>
</x-app-layout>
