@extends('layouts.member')

@section('title', 'Update Sign-Up — ' . $show->name)

@section('content')
<div class="space-y-6">

    <div>
        <a href="{{ route('member.shows.show', $show) }}" class="text-sm text-gray-400 hover:text-white transition flex items-center gap-1 mb-4">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
            Back to {{ $show->name }}
        </a>
        <h1 class="text-2xl font-bold text-white">Update Sign-Up Details</h1>
        <p class="text-gray-400 text-sm mt-1">{{ $show->name }} &middot; {{ $show->start_date->format('d/m/Y') }}</p>
    </div>

    <div class="bg-gray-900 border border-white/10 rounded-xl p-6">
        <form method="POST" action="{{ route('member.shows.signup.update', $show) }}" class="space-y-5">
            @csrf
            @method('PUT')

            <div class="space-y-4">
                <h2 class="text-sm font-semibold text-gray-400 uppercase tracking-wide">Notes</h2>
                <p class="text-xs text-gray-500">Describe what you're bringing or any space requirements.</p>
                <textarea name="notes" rows="2" maxlength="{{ setting('max_notes_length', 500) }}"
                          placeholder="e.g. Bringing banners and a display unit, need to load from the boot"
                          class="w-full bg-gray-800 border border-white/10 text-white rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-amber-500 resize-none">{{ old('notes', $signup->notes) }}</textarea>
                @error('notes') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            @if($signup->role === 'driver')
            <div class="space-y-2">
                <h2 class="text-sm font-semibold text-gray-400 uppercase tracking-wide">Passenger Seats</h2>
                <p class="text-xs text-gray-500">How many passenger seats are available in your vehicle for this show?</p>
                <input type="number" name="car_seats_override"
                       value="{{ old('car_seats_override', $signup->car_seats_override ?? auth()->user()->car_seats) }}"
                       min="1" max="{{ setting('max_car_seats', 20) }}"
                       class="w-24 bg-gray-800 border border-white/10 text-white rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-amber-500">
                @error('car_seats_override') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
            @endif

            <div class="space-y-4">
                <h2 class="text-sm font-semibold text-gray-400 uppercase tracking-wide">Accommodation</h2>
                <p class="text-xs text-gray-500">Tent space sharing is arranged informally — members can see who has space on the show page.</p>

                <div class="flex items-center gap-3">
                    <input type="checkbox" id="needs_tent_space" name="needs_tent_space" value="1"
                           {{ $signup->needs_tent_space ? 'checked' : '' }}
                           class="w-4 h-4 rounded border-gray-600 bg-gray-800 text-amber-500 focus:ring-amber-500 focus:ring-offset-gray-900">
                    <label for="needs_tent_space" class="text-sm text-gray-300">I need a tent space at this show</label>
                </div>

                <div>
                    <label for="tent_spaces_available" class="block text-sm text-gray-300 mb-1">
                        Tent spaces I can offer to others
                    </label>
                    <input type="number" id="tent_spaces_available" name="tent_spaces_available"
                           min="0" max="10"
                           value="{{ old('tent_spaces_available', $signup->tent_spaces_available) }}"
                           class="w-24 bg-gray-800 border border-white/10 rounded-lg px-3 py-2 text-white text-sm focus:outline-none focus:ring-1 focus:ring-amber-500">
                    <p class="text-xs text-gray-500 mt-1">Enter 0 if you cannot offer any spaces.</p>
                </div>
            </div>

            <div class="pt-4 border-t border-white/10 flex gap-3">
                <button type="submit"
                        class="bg-amber-500 hover:bg-amber-400 text-gray-950 text-sm font-semibold px-5 py-2.5 rounded-lg transition">
                    Save Changes
                </button>
                <a href="{{ route('member.shows.show', $show) }}"
                   class="text-sm text-gray-400 hover:text-white transition px-5 py-2.5">
                    Cancel
                </a>
            </div>
        </form>
    </div>

</div>
@endsection
