@extends('layouts.member')

@section('title', 'Sign Up — ' . $show->name)

@section('content')
<div class="max-w-lg space-y-6" x-data="{ role: '{{ old('role', '') }}', addingLocation: false }">

    <div>
        <a href="{{ route('member.shows.show', $show) }}" class="text-sm text-gray-400 hover:text-white transition flex items-center gap-1 mb-4">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
            Back to {{ $show->name }}
        </a>
        <h1 class="text-2xl font-bold text-white">Sign Up</h1>
        <p class="text-gray-400 text-sm mt-1">{{ $show->name }} &middot; {{ $show->start_date->format('d/m/Y') }}</p>
    </div>

    <form method="POST" action="{{ route('member.shows.signup.store', $show) }}" class="space-y-5">
        @csrf

        {{-- Role selection --}}
        <div class="bg-gray-900 border border-white/10 rounded-xl p-5 space-y-3">
            <p class="text-sm font-medium text-gray-300">How will you be attending?</p>

            <label class="flex items-center gap-3 p-3 border border-white/10 rounded-lg cursor-pointer hover:border-white/20 transition"
                   :class="role === 'driver' ? 'border-amber-500/50 bg-amber-500/5' : ''">
                <input type="radio" name="role" value="driver" x-model="role"
                       class="text-amber-500 border-gray-600 focus:ring-amber-500">
                <div>
                    <p class="text-white text-sm font-medium">I will drive</p>
                    <p class="text-gray-500 text-xs">You have a car and can take passengers</p>
                </div>
            </label>

            <label class="flex items-center gap-3 p-3 border border-white/10 rounded-lg cursor-pointer hover:border-white/20 transition"
                   :class="role === 'passenger' ? 'border-amber-500/50 bg-amber-500/5' : ''">
                <input type="radio" name="role" value="passenger" x-model="role"
                       class="text-amber-500 border-gray-600 focus:ring-amber-500">
                <div>
                    <p class="text-white text-sm font-medium">I need a lift / making my own way</p>
                    <p class="text-gray-500 text-xs">You'd like a pickup or are travelling independently</p>
                </div>
            </label>

            @error('role') <p class="text-red-400 text-xs">{{ $message }}</p> @enderror
        </div>

        {{-- Driver section --}}
        <div x-show="role === 'driver'" x-cloak class="bg-gray-900 border border-white/10 rounded-xl p-5 space-y-4">
            <p class="text-sm font-medium text-gray-300">Your driving details</p>

            @php $user = auth()->user(); @endphp

            @if($user->willing_to_drive && $user->car_seats)
            <div class="text-sm text-gray-400 space-y-3">
                <div>
                    <label class="block text-xs text-gray-500 mb-1">Passenger seats available for this show</label>
                    <input type="number" name="car_seats_override"
                           value="{{ old('car_seats_override', $user->car_seats) }}" min="1" max="{{ setting('max_car_seats', 20) }}"
                           class="w-24 bg-gray-800 border border-white/10 text-white rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-amber-500">
                    <p class="text-xs text-gray-600 mt-1">Default from your profile: {{ $user->car_seats }}. Change if you're taking a different vehicle.</p>
                    @error('car_seats_override') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                @if($user->mpg)
                <p class="text-xs text-gray-500">MPG: {{ $user->mpg }} &middot; <a href="{{ route('member.account.show') }}" class="text-amber-400 hover:text-amber-300">Update profile defaults</a></p>
                @endif
            </div>
            @else
            <p class="text-sm text-red-400">Your profile doesn't have driving details. <a href="{{ route('member.account.show') }}" class="underline">Update your account</a> before signing up as a driver.</p>
            @endif

        </div>

        {{-- Passenger section --}}
        <div x-show="role === 'passenger'" x-cloak class="bg-gray-900 border border-white/10 rounded-xl p-5 space-y-4">
            <p class="text-sm font-medium text-gray-300">Pickup location</p>

            @if($pickupLocations->isNotEmpty())
            <div class="space-y-2">
                @foreach($pickupLocations as $loc)
                <label class="flex items-center gap-3 p-3 border border-white/10 rounded-lg cursor-pointer hover:border-white/20 transition">
                    <input type="radio" name="pickup_location_id" value="{{ $loc->id }}"
                           @checked(old('pickup_location_id', $loc->is_default ? $loc->id : null) == $loc->id)
                           class="text-amber-500 border-gray-600 focus:ring-amber-500">
                    <div>
                        <p class="text-white text-sm font-medium">{{ $loc->label }}
                            @if($loc->is_default)
                            <span class="text-xs text-amber-400 ml-1">default</span>
                            @endif
                        </p>
                        <p class="text-gray-500 text-xs">{{ $loc->address }}</p>
                    </div>
                </label>
                @endforeach
            </div>
            @endif

            {{-- Add new location inline --}}
            <div>
                <button type="button" @click="addingLocation = !addingLocation"
                        class="text-sm text-amber-400 hover:text-amber-300 transition">
                    <span x-text="addingLocation ? '— Cancel' : '+ Add a new pickup location'"></span>
                </button>

                <div x-show="addingLocation" x-cloak class="mt-3 space-y-3 p-3 border border-white/10 rounded-lg bg-gray-800/50">
                    <div>
                        <label class="block text-xs text-gray-400 mb-1">Label (e.g. "Home", "Park & Ride")</label>
                        <input type="text" name="new_location_label" value="{{ old('new_location_label') }}"
                               class="w-full bg-gray-800 border border-white/10 text-white rounded px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-amber-500">
                    </div>
                    <div>
                        <label class="block text-xs text-gray-400 mb-1">Address</label>
                        <input type="text" name="new_location_address" value="{{ old('new_location_address') }}"
                               class="w-full bg-gray-800 border border-white/10 text-white rounded px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-amber-500">
                    </div>
                </div>
            </div>

        </div>

        {{-- Notes — shown for all roles --}}
        <div x-show="role !== ''" x-cloak class="bg-gray-900 border border-white/10 rounded-xl p-5 space-y-3">
            <p class="text-sm font-medium text-gray-300">Notes</p>
            <p class="text-xs text-gray-500">Optionally describe what you're bringing or any space requirements (e.g. "Bringing a large display stand, need boot access").</p>
            <textarea name="notes" rows="2" maxlength="{{ setting('max_notes_length', 500) }}"
                      placeholder="e.g. Bringing banners and a display unit, need to load from the boot"
                      class="w-full bg-gray-800 border border-white/10 text-white rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-amber-500 resize-none">{{ old('notes') }}</textarea>
            @error('notes') <p class="text-red-400 text-xs">{{ $message }}</p> @enderror
        </div>

        {{-- Tent space — shown for all roles --}}
        <div x-show="role !== ''" x-cloak class="bg-gray-900 border border-white/10 rounded-xl p-5 space-y-3">
            <p class="text-sm font-medium text-gray-300">Accommodation</p>
            <label class="flex items-center gap-2 cursor-pointer">
                <input type="hidden" name="needs_tent_space" value="0">
                <input type="checkbox" name="needs_tent_space" value="1" @checked(old('needs_tent_space'))
                       class="rounded border-gray-600 text-amber-500 focus:ring-amber-500">
                <span class="text-sm text-gray-300">I need a tent space</span>
            </label>
            <div>
                <label class="block text-sm text-gray-400 mb-1">Spare tent spaces I can offer</label>
                <input type="number" name="tent_spaces_available" value="{{ old('tent_spaces_available', 0) }}" min="0"
                       class="w-32 bg-gray-800 border border-white/10 text-white rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-amber-500">
            </div>
        </div>

        <div x-show="role !== ''" x-cloak>
            <button type="submit"
                    class="w-full bg-amber-500 hover:bg-amber-400 text-gray-950 font-semibold py-3 rounded-xl transition">
                Confirm Sign-Up
            </button>
        </div>

    </form>
</div>
@endsection
