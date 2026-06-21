@extends('layouts.member')

@section('title', 'Shows')

@section('content')
<div class="space-y-6">

    <div>
        <h1 class="text-2xl font-bold text-white">Shows</h1>
        <p class="text-gray-400 text-sm mt-1">Events available to your group</p>
    </div>

    @if($shows->isEmpty())
    <div class="bg-gray-900 border border-white/10 rounded-xl p-8 text-center">
        <p class="text-gray-400">No shows are currently available for your group.</p>
    </div>
    @else
    <div class="space-y-3">
        @foreach($shows as $show)
        <a href="{{ route('member.shows.show', $show) }}"
           class="block bg-gray-900 border border-white/10 hover:border-white/20 rounded-xl p-5 transition">
            <div class="flex items-center justify-between">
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
                        {{ ucfirst($show->userSignup->role) }}
                    </span>
                    @else
                    <span class="text-xs text-gray-500">Not signed up</span>
                    @endif
                    <svg class="w-4 h-4 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                    </svg>
                </div>
            </div>
        </a>
        @endforeach
    </div>
    @endif

</div>
@endsection
