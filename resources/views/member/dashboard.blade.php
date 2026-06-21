@extends('layouts.member')

@section('title', 'Dashboard')

@section('content')
<div class="space-y-6">

    <div>
        <h1 class="text-2xl font-bold text-white">Welcome back, {{ auth()->user()->name }}</h1>
        <p class="text-gray-400 text-sm mt-1">
            {{ auth()->user()->group?->name ?? 'No group assigned' }}
        </p>
    </div>

    <div>
        <h2 class="text-sm font-semibold text-gray-400 uppercase tracking-wide mb-3">Your Upcoming Shows</h2>

        @if($upcomingShows->isEmpty())
        <div class="bg-gray-900 border border-white/10 rounded-xl p-8 text-center">
            <p class="text-gray-400">No shows are currently available for your group.</p>
        </div>
        @else
        <div class="space-y-3">
            @foreach($upcomingShows as $show)
            <div class="bg-gray-900 border border-white/10 rounded-xl p-5 flex items-center justify-between">
                <div>
                    <h3 class="font-semibold text-white">{{ $show->name }}</h3>
                    <p class="text-sm text-gray-400 mt-0.5">
                        {{ $show->location_name }} &middot;
                        {{ $show->start_date->format('d/m/Y') }}
                        @if($show->start_date->ne($show->end_date))
                        &ndash; {{ $show->end_date->format('d/m/Y') }}
                        @endif
                    </p>
                </div>
                <div class="flex items-center gap-3">
                    @if($show->userSignup && $show->userSignup->status !== 'cancelled')
                    <span class="text-xs bg-green-900/50 text-green-300 border border-green-500/30 px-2.5 py-1 rounded-full">
                        Signed up &middot; {{ ucfirst($show->userSignup->role) }}
                    </span>
                    <a href="{{ route('member.shows.show', $show) }}"
                       class="text-sm text-gray-400 hover:text-white transition">View</a>
                    @else
                    <a href="{{ route('member.shows.signup.create', $show) }}"
                       class="bg-amber-500 hover:bg-amber-400 text-gray-950 text-sm font-semibold px-4 py-2 rounded-lg transition">
                        Sign Up Now
                    </a>
                    @endif
                </div>
            </div>
            @endforeach
        </div>
        @endif
    </div>

</div>
@endsection
