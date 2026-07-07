@extends('layouts.member')

@section('title', $show->name)

@section('content')
<div class="space-y-6">

    {{-- Back --}}
    <a href="{{ route('member.shows.index') }}" class="text-sm text-gray-400 hover:text-white transition flex items-center gap-1">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
        </svg>
        All Shows
    </a>

    {{-- Show details --}}
    <div class="bg-gray-900 border border-white/10 rounded-xl p-6">
        <h1 class="text-2xl font-bold text-white mb-1">{{ $show->name }}</h1>
        <p class="text-gray-400 text-sm">{{ $show->location_name }}, {{ $show->location_address }}</p>

        <div class="mt-4 flex flex-wrap gap-4 text-sm">
            <div>
                <span class="text-gray-500">Dates</span>
                <p class="text-white font-medium">
                    {{ $show->start_date->format('d/m/Y') }}
                    @if($show->start_date->ne($show->end_date))
                    &ndash; {{ $show->end_date->format('d/m/Y') }}
                    @endif
                </p>
            </div>
            @if($show->max_attendees)
            <div>
                <span class="text-gray-500">Max Attendees</span>
                <p class="text-white font-medium">{{ $show->max_attendees }}</p>
            </div>
            @endif
        </div>
    </div>

    {{-- Sign-up status / form / cancel --}}
    @if($userSignup && $userSignup->status !== 'cancelled')
    <div class="bg-gray-900 border border-white/10 rounded-xl p-6">
        <h2 class="text-sm font-semibold text-gray-400 uppercase tracking-wide mb-3">Your Sign-Up</h2>
        <div class="flex items-center justify-between">
            <div>
                <p class="text-white font-medium">
                    {{ $userSignup->role === 'driver' ? 'You are driving' : 'You need a lift / making your own way' }}
                </p>
                @if($userSignup->pickupLocation)
                <p class="text-sm text-gray-400 mt-1">Pickup: {{ $userSignup->pickupLocation->label }} — {{ $userSignup->pickupLocation->address }}</p>
                @endif
                @if($userSignup->car_seats_override && $userSignup->role === 'driver')
                <p class="text-sm text-gray-400 mt-1">Passenger seats for this show: {{ $userSignup->car_seats_override }}</p>
                @endif
                @if($userSignup->tent_spaces_available > 0)
                <p class="text-sm text-gray-400 mt-1">Offering {{ $userSignup->tent_spaces_available }} spare tent space(s)</p>
                @endif
                @if($userSignup->needs_tent_space)
                <p class="text-sm text-gray-400 mt-1">You need a tent space</p>
                @endif
                @if($userSignup->notes)
                <p class="text-sm text-gray-400 mt-2 italic">"{{ $userSignup->notes }}"</p>
                @endif
            </div>
            <span class="text-xs bg-green-900/50 text-green-300 border border-green-500/30 px-2.5 py-1 rounded-full">
                {{ ucfirst($userSignup->status) }}
            </span>
        </div>

        @if($canCancel)
        <form method="POST" action="{{ route('member.shows.signup.destroy', $show) }}"
              class="mt-4" onsubmit="return confirm('Cancel your sign-up for this show?')">
            @csrf
            @method('DELETE')
            <button type="submit"
                    class="text-sm text-red-400 hover:text-red-300 transition">
                Cancel my sign-up
            </button>
        </form>
        @elseif($userSignup)
        @php
            $lockedMsg = setting('signup_locked_message', 'Sign-ups are locked {days} days before the show. Contact your {role} to make changes.');
            $lockedMsg = str_replace(['{days}', '{role}'], [setting('signup_cutoff_days', 7), setting('email_contact_role', 'Group Reeve')], $lockedMsg);
        @endphp
        <p class="mt-3 text-xs text-gray-500">{{ $lockedMsg }}</p>
        @endif

        {{-- Fuel cost display --}}
        <div class="mt-4 pt-4 border-t border-white/10">
            @if($userSignup->role === 'driver')
                @if($fuelCalculation)
                <div class="text-sm space-y-0.5">
                    <p class="text-gray-400">Estimated fuel cost: <span class="text-amber-400 font-semibold">£{{ number_format($fuelCalculation->total_cost_gbp, 2) }}</span>
                        <span class="text-gray-500">({{ $fuelCalculation->total_distance_miles }} miles)</span></p>
                    <p class="text-gray-400">Collect from each of your {{ $fuelCalculation->occupant_count - 1 }} passenger(s):
                        <span class="text-white font-semibold">£{{ number_format($fuelCalculation->cost_per_person_gbp, 2) }}</span></p>
                </div>
                @else
                <p class="text-sm text-gray-500">Fuel cost will be calculated once car assignments are confirmed.</p>
                @endif
                <a href="{{ route('member.shows.pickups.index', $show) }}"
                   class="mt-3 inline-flex items-center text-sm text-amber-400 hover:text-amber-300 transition">
                    Review passenger pickups →
                </a>
            @elseif($userSignup->role === 'passenger')
                @if($myFuelShare)
                <p class="text-sm text-gray-400">Your estimated fuel contribution:
                    <span class="text-white font-semibold">£{{ number_format($myFuelShare->share_gbp, 2) }}</span></p>
                @elseif($userSignup->carAssignment)
                <p class="text-sm text-gray-500">Fuel cost will be calculated once car assignments are confirmed.</p>
                @else
                <p class="text-sm text-gray-500">You haven't been assigned to a car yet.</p>
                @endif
            @endif
        </div>
    </div>

    @elseif($canSignUp)
    <div class="bg-gray-900 border border-white/10 rounded-xl p-6">
        <h2 class="text-sm font-semibold text-gray-400 uppercase tracking-wide mb-3">Sign Up</h2>
        <p class="text-gray-300 text-sm mb-4">You haven't signed up for this show yet.</p>
        <a href="{{ route('member.shows.signup.create', $show) }}"
           class="inline-block bg-amber-500 hover:bg-amber-400 text-gray-950 text-sm font-semibold px-5 py-2.5 rounded-lg transition">
            Sign Up Now
        </a>
    </div>
    @else
    <div class="bg-gray-900 border border-white/10 rounded-xl p-6">
        <p class="text-gray-400 text-sm">Sign-ups are not available for this show.</p>
    </div>
    @endif

    {{-- Accommodation --}}
    @if($userSignup && $userSignup->status !== 'cancelled')
    <div class="bg-gray-900 border border-white/10 rounded-xl p-6 space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="text-sm font-semibold text-gray-400 uppercase tracking-wide">Tent Spaces</h2>
            @if($show->start_date->isAfter(now()->addDays(setting('signup_cutoff_days', 7))))
            <a href="{{ route('member.shows.signup.edit', $show) }}"
               class="text-xs text-amber-400 hover:text-amber-300 transition">Update my tent details →</a>
            @endif
        </div>

        {{-- Tent spaces available --}}
        @if($tentSpaceOffers->isEmpty())
        <p class="text-gray-500 text-sm">No members from your group are currently offering spare tent spaces.</p>
        @else
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="text-left">
                        <th class="pb-2 text-xs text-gray-500 font-medium">Member</th>
                        <th class="pb-2 text-xs text-gray-500 font-medium text-right">Spaces Offered</th>
                        <th class="pb-2 text-xs text-gray-500 font-medium text-right">Spaces Remaining</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/5">
                    @foreach($tentSpaceOffers as $offer)
                    @php $firstName = explode(' ', $offer->offeringSignup->user->name)[0]; @endphp
                    <tr class="{{ $offer->offeringSignup->user_id === auth()->id() ? 'text-amber-400' : 'text-gray-300' }}">
                        <td class="py-2">
                            {{ $firstName }}
                            @if($offer->offeringSignup->user_id === auth()->id())
                            <span class="text-xs text-gray-500">(you)</span>
                            @endif
                        </td>
                        <td class="py-2 text-right">{{ $offer->spaces_offered }}</td>
                        <td class="py-2 text-right font-medium">{{ $offer->spacesRemaining() }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif

        {{-- User's own tent space need --}}
        <div class="pt-3 border-t border-white/10">
            @if($userSignup->needs_tent_space)
            <p class="text-sm text-gray-300">
                You've indicated you need a tent space. Contact a member offering space directly.
            </p>
            @else
            <p class="text-sm text-gray-500">
                If you need a tent space,
                @if($show->start_date->isAfter(now()->addDays(setting('signup_cutoff_days', 7))))
                <a href="{{ route('member.shows.signup.edit', $show) }}" class="text-amber-400 hover:text-amber-300">update your sign-up</a>.
                @else
                contact your Reeve.
                @endif
            </p>
            @endif
        </div>
    </div>
    @endif

</div>
@endsection
