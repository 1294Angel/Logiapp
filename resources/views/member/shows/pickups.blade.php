@extends('layouts.member')

@section('title', 'Passenger Pickups — ' . $show->name)

@section('content')
<div class="space-y-6">

    <div>
        <a href="{{ route('member.shows.show', $show) }}" class="text-sm text-gray-400 hover:text-white transition flex items-center gap-1 mb-4">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
            Back to {{ $show->name }}
        </a>
        <h1 class="text-2xl font-bold text-white">Passenger Pickups</h1>
        <p class="text-gray-400 text-sm mt-1">{{ $show->name }} &middot; {{ $show->start_date->format('d/m/Y') }}</p>
    </div>

    @if(! $hasAssignments)
    <div class="bg-gray-900 border border-white/10 rounded-xl p-8 text-center">
        <p class="text-gray-400">Car assignments haven't been made yet. Check back closer to the show date.</p>
    </div>
    @else

    {{-- Summary / fuel breakdown --}}
    @if($assignments->every(fn ($a) => $a->pickup_status !== 'pending'))
        @if($fuelCalculation)
        <div class="bg-gray-900 border border-white/10 rounded-xl p-5 space-y-4">
            <h2 class="text-sm font-semibold text-gray-400 uppercase tracking-wide">Route &amp; Fuel Cost</h2>
            <div class="grid grid-cols-3 gap-4 text-sm">
                <div>
                    <p class="text-gray-500">Total Distance</p>
                    <p class="text-white font-semibold text-lg">{{ $fuelCalculation->total_distance_miles }} mi</p>
                </div>
                <div>
                    <p class="text-gray-500">Total Cost</p>
                    <p class="text-white font-semibold text-lg">£{{ number_format($fuelCalculation->total_cost_gbp, 2) }}</p>
                </div>
                <div>
                    <p class="text-gray-500">Cost Per Person</p>
                    <p class="text-amber-400 font-semibold text-lg">£{{ number_format($fuelCalculation->cost_per_person_gbp, 2) }}</p>
                </div>
            </div>
            @if($fuelCalculation->passengerShares->isNotEmpty())
            <div class="pt-3 border-t border-white/10">
                <p class="text-xs text-gray-500 mb-2 uppercase tracking-wide">Passenger Shares</p>
                <div class="space-y-1.5">
                    @foreach($fuelCalculation->passengerShares as $share)
                    <div class="flex items-center justify-between text-sm">
                        <span class="text-gray-300">{{ $share->passengerSignup->user->name }}</span>
                        <span class="text-white font-medium">£{{ number_format($share->share_gbp, 2) }}</span>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif
        </div>
        @else
        <div class="bg-green-900/30 border border-green-500/30 rounded-xl p-4">
            <p class="text-green-300 text-sm font-medium">
                Your car — {{ $confirmedCount }} passenger(s) confirmed. Route and cost will be calculated shortly.
            </p>
        </div>
        @endif
    @endif

    <div class="bg-gray-900 border border-white/10 rounded-xl overflow-hidden">
        <div class="px-5 py-4 border-b border-white/10">
            <h2 class="text-sm font-semibold text-gray-300">Assigned Passengers</h2>
        </div>
        <div class="divide-y divide-white/5">
            @foreach($assignments as $assignment)
            <div class="p-5 flex items-start justify-between gap-4">
                <div class="flex-1">
                    <p class="text-white font-medium text-sm">{{ $assignment->passengerSignup->user->name }}</p>
                    @if($assignment->passengerSignup->pickupLocation)
                    <p class="text-gray-400 text-sm mt-0.5">
                        {{ $assignment->passengerSignup->pickupLocation->label }} —
                        {{ $assignment->passengerSignup->pickupLocation->address }}
                    </p>
                    @else
                    <p class="text-gray-600 text-sm mt-0.5">No pickup location specified</p>
                    @endif
                </div>
                <div class="flex items-center gap-2 flex-shrink-0">
                    @if($assignment->pickup_status === 'pending')
                    <form method="POST" action="{{ route('member.shows.pickups.confirm', [$show, $assignment]) }}">
                        @csrf
                        <button type="submit"
                                class="bg-green-600 hover:bg-green-500 text-white text-xs font-semibold px-3 py-1.5 rounded-lg transition">
                            Accept
                        </button>
                    </form>
                    <form method="POST" action="{{ route('member.shows.pickups.decline', [$show, $assignment]) }}"
                          onsubmit="return confirm('Decline this pickup? The Reeve will be notified.')">
                        @csrf
                        <button type="submit"
                                class="bg-red-900/50 hover:bg-red-800/50 border border-red-500/30 text-red-300 text-xs font-semibold px-3 py-1.5 rounded-lg transition">
                            Decline
                        </button>
                    </form>
                    @elseif($assignment->pickup_status === 'confirmed')
                    <span class="text-xs bg-green-900/50 text-green-300 border border-green-500/30 px-2.5 py-1 rounded-full">Accepted</span>
                    @elseif($assignment->pickup_status === 'declined')
                    <span class="text-xs bg-gray-800 text-gray-500 px-2.5 py-1 rounded-full">Declined</span>
                    @endif
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @endif

</div>
@endsection
