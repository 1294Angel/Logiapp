@extends('layouts.member')

@section('title', 'My Account')

@section('content')
<div class="space-y-8">

    <h1 class="text-2xl font-bold text-white">My Account</h1>

    {{-- Profile section --}}
    <div class="bg-gray-900 border border-white/10 rounded-xl p-6">
        <h2 class="text-sm font-semibold text-gray-400 uppercase tracking-wide mb-5">Profile</h2>

        <div class="mb-5 space-y-3">
            <div>
                <p class="text-xs text-gray-500 mb-0.5">Name</p>
                <p class="text-white text-sm font-medium">{{ $user->name }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500 mb-0.5">Email</p>
                <p class="text-white text-sm font-medium">{{ $user->email }}</p>
                <p class="text-xs text-gray-600 mt-0.5">Contact your Reeve to change your email.</p>
            </div>
        </div>

        <form method="POST" action="{{ route('member.account.update') }}" class="space-y-4"
              x-data="{ drive: {{ $user->willing_to_drive ? 'true' : 'false' }} }">
            @csrf
            @method('PUT')

            <div>
                <label for="group_id" class="block text-sm font-medium text-white mb-1">Group</label>
                <select id="group_id" name="group_id"
                        class="w-full sm:w-72 bg-gray-800 border border-white/10 text-white rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-amber-500">
                    @foreach($groups as $group)
                    <option value="{{ $group->id }}" @selected(old('group_id', $user->group_id) == $group->id)>{{ $group->name }}</option>
                    @endforeach
                </select>
                <p class="text-xs text-gray-500 mt-1">Changing your group clears your passenger avoid list.</p>
                @error('group_id') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            <label class="flex items-center gap-3 cursor-pointer">
                <input type="hidden" name="willing_to_drive" value="0">
                <input type="checkbox" name="willing_to_drive" value="1"
                       x-model="drive"
                       @checked($user->willing_to_drive)
                       class="w-4 h-4 rounded border-gray-600 text-amber-500 focus:ring-amber-500">
                <div>
                    <p class="text-sm font-medium text-white">I am willing to drive</p>
                    <p class="text-xs text-gray-500">Makes you available as a driver for shows</p>
                </div>
            </label>

            <div x-show="drive" x-cloak class="space-y-3 pl-7">
                <div>
                    <label class="block text-sm text-gray-400 mb-1">Car seats available for passengers</label>
                    <input type="number" name="car_seats" value="{{ old('car_seats', $user->car_seats) }}" min="1" max="20"
                           class="w-32 bg-gray-800 border border-white/10 text-white rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-amber-500">
                    @error('car_seats') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm text-gray-400 mb-1">Average MPG</label>
                    <input type="number" name="mpg" value="{{ old('mpg', $user->mpg) }}" min="1" max="200" step="0.1"
                           class="w-32 bg-gray-800 border border-white/10 text-white rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-amber-500">
                    @error('mpg') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="pt-2">
                <button type="submit"
                        class="bg-amber-500 hover:bg-amber-400 text-gray-950 text-sm font-semibold px-5 py-2 rounded-lg transition">
                    Save Profile
                </button>
            </div>
        </form>
    </div>

    {{-- Avoid List (drivers only) --}}
    @if($user->willing_to_drive)
    <div class="bg-gray-900 border border-white/10 rounded-xl p-6">
        <h2 class="text-sm font-semibold text-gray-400 uppercase tracking-wide mb-1">Passenger Avoid List</h2>
        <p class="text-xs text-gray-500 mb-4">People on this list will never be assigned to your car during sorting.</p>

        @if($user->blockedPassengers->isNotEmpty())
        <div class="space-y-1 mb-5">
            @foreach($user->blockedPassengers as $block)
            <div class="flex items-center justify-between py-2 border-b border-white/5 last:border-0">
                <span class="text-sm text-white">{{ $block->passenger->name }}</span>
                <form method="POST" action="{{ route('member.account.blocked-passengers.destroy', $block->passenger) }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="text-xs text-red-400 hover:text-red-300 transition">Remove</button>
                </form>
            </div>
            @endforeach
        </div>
        @else
        <p class="text-gray-500 text-sm mb-4">No one on your avoid list yet.</p>
        @endif

        @if($groupMembers->isNotEmpty())
        <form method="POST" action="" x-data="{ selected: '' }"
              :action="'{{ url('account/blocked-passengers') }}/' + selected">
            @csrf
            <div class="flex items-center gap-3">
                <select x-model="selected" name="_passenger_id"
                        class="bg-gray-800 border border-white/10 text-white rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-amber-500">
                    <option value="">Select a group member…</option>
                    @foreach($groupMembers as $member)
                    <option value="{{ $member->id }}">{{ $member->name }}</option>
                    @endforeach
                </select>
                <button type="submit" :disabled="!selected"
                        class="bg-amber-500 hover:bg-amber-400 disabled:opacity-40 text-gray-950 text-sm font-semibold px-4 py-2 rounded-lg transition">
                    Add to list
                </button>
            </div>
        </form>
        @endif
    </div>
    @endif

    {{-- Pickup Locations --}}
    <div class="bg-gray-900 border border-white/10 rounded-xl p-6">
        <h2 class="text-sm font-semibold text-gray-400 uppercase tracking-wide mb-4">Pickup Locations</h2>

        @if($user->pickupLocations->isNotEmpty())
        <div class="space-y-2 mb-5">
            @foreach($user->pickupLocations->sortByDesc('is_default') as $loc)
            <div class="flex items-center justify-between py-3 border-b border-white/5 last:border-0">
                <div>
                    <p class="text-white text-sm font-medium">
                        {{ $loc->label }}
                        @if($loc->is_default)
                        <span class="text-xs text-amber-400 ml-1.5 bg-amber-400/10 px-1.5 py-0.5 rounded">default</span>
                        @endif
                    </p>
                    <p class="text-gray-500 text-xs">{{ $loc->address }}</p>
                </div>
                <div class="flex items-center gap-3">
                    @if(! $loc->is_default)
                    <form method="POST" action="{{ route('member.pickup-locations.setDefault', $loc) }}">
                        @csrf
                        @method('PUT')
                        <button type="submit" class="text-xs text-gray-400 hover:text-white transition">Set default</button>
                    </form>
                    @endif
                    <form method="POST" action="{{ route('member.pickup-locations.destroy', $loc) }}"
                          onsubmit="return confirm('Delete this pickup location?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-xs text-red-400 hover:text-red-300 transition">Delete</button>
                    </form>
                </div>
            </div>
            @endforeach
        </div>
        @else
        <p class="text-gray-500 text-sm mb-4">No pickup locations saved yet.</p>
        @endif

        {{-- Add new --}}
        <form method="POST" action="{{ route('member.pickup-locations.store') }}" class="space-y-3"
              x-data="{ open: false }">
            @csrf
            <button type="button" @click="open = !open"
                    class="text-sm text-amber-400 hover:text-amber-300 transition">
                <span x-text="open ? '— Cancel' : '+ Add pickup location'"></span>
            </button>
            <div x-show="open" x-cloak class="space-y-3 p-4 border border-white/10 rounded-lg bg-gray-800/50">
                <div>
                    <label class="block text-xs text-gray-400 mb-1">Label</label>
                    <input type="text" name="label" value="{{ old('label') }}" placeholder="e.g. Home, Park & Ride"
                           class="w-full bg-gray-800 border border-white/10 text-white rounded px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-amber-500">
                    @error('label') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs text-gray-400 mb-1">Address</label>
                    <input type="text" name="address" value="{{ old('address') }}"
                           class="w-full bg-gray-800 border border-white/10 text-white rounded px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-amber-500">
                    @error('address') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <button type="submit"
                        class="bg-amber-500 hover:bg-amber-400 text-gray-950 text-sm font-semibold px-4 py-2 rounded-lg transition">
                    Save Location
                </button>
            </div>
        </form>
    </div>

    {{-- Your Data --}}
    <div class="bg-gray-900 border border-white/10 rounded-xl p-6">
        <h2 class="text-sm font-semibold text-gray-400 uppercase tracking-wide mb-1">Your Data</h2>
        <p class="text-xs text-gray-500 mb-4">You have the right to access and download all personal data we hold about you.</p>

        <a href="{{ route('member.account.export') }}"
           class="inline-block bg-gray-800 hover:bg-gray-700 border border-white/10 text-white text-sm font-medium px-4 py-2 rounded-lg transition">
            Export my data (JSON)
        </a>
    </div>

    {{-- Delete Account --}}
    <div class="bg-gray-900 border border-red-900/40 rounded-xl p-6"
         x-data="{ open: false, confirmed: false }">
        <h2 class="text-sm font-semibold text-red-400 uppercase tracking-wide mb-1">Delete My Account</h2>
        <p class="text-xs text-gray-500 mb-4">
            Permanently deletes all personal data we hold about you — your name, email, pickup locations, and preferences.
            Show history entries are anonymised. This action is <span class="text-red-400 font-medium">immediate and cannot be undone</span>.
        </p>

        <button type="button" @click="open = !open"
                class="text-sm text-red-400 hover:text-red-300 transition">
            <span x-text="open ? '— Cancel' : 'Delete my account'"></span>
        </button>

        <div x-show="open" x-cloak class="mt-4 space-y-4 p-4 border border-red-900/40 rounded-lg bg-red-950/20">
            <label class="flex items-start gap-3 cursor-pointer">
                <input type="checkbox" x-model="confirmed"
                       class="mt-0.5 w-4 h-4 rounded border-gray-600 text-red-500 focus:ring-red-500">
                <span class="text-sm text-gray-300">I understand this will permanently delete my account and all personal data. This cannot be undone.</span>
            </label>

            <form method="POST" action="{{ route('member.account.destroy') }}"
                  onsubmit="return confirm('Are you absolutely sure? This is permanent.')">
                @csrf
                @method('DELETE')
                <button type="submit" :disabled="!confirmed"
                        class="bg-red-600 hover:bg-red-500 disabled:opacity-40 disabled:cursor-not-allowed text-white text-sm font-semibold px-5 py-2 rounded-lg transition">
                    Permanently delete my account
                </button>
            </form>
        </div>
    </div>

    {{-- Show History --}}
    <div class="bg-gray-900 border border-white/10 rounded-xl p-6">
        <h2 class="text-sm font-semibold text-gray-400 uppercase tracking-wide mb-4">Show History</h2>

        @if($pastSignups->isEmpty())
        <p class="text-gray-500 text-sm">No past shows yet.</p>
        @else
        <div class="space-y-2">
            @foreach($pastSignups as $signup)
            <div class="flex items-center justify-between py-2 border-b border-white/5 last:border-0">
                <div>
                    <p class="text-white text-sm font-medium">{{ $signup->show->name }}</p>
                    <p class="text-gray-500 text-xs">{{ $signup->show->start_date->format('d/m/Y') }} &middot; {{ auth()->user()->group?->name }}</p>
                </div>
                <span class="text-xs text-gray-400 capitalize">{{ $signup->role }}</span>
            </div>
            @endforeach
        </div>
        @endif
    </div>

</div>
@endsection
