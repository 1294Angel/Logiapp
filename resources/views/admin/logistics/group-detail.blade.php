@extends('layouts.admin')

@section('title', 'Logistics — ' . $show->name . ' / ' . $group->name)

@section('content')
<div class="space-y-6" x-data="{ assignModal: false, assignPassengerId: null, assignPassengerName: '' }">

    {{-- Header --}}
    <div class="flex items-start justify-between">
        <div>
            <a href="{{ route('admin.logistics.show', $show) }}" class="text-sm text-gray-400 hover:text-gray-600 transition mb-2 block">&larr; {{ $show->name }}</a>
            <h2 class="text-lg font-semibold text-gray-800">{{ $show->name }} — {{ $group->name }}</h2>
            <p class="text-sm text-gray-500">{{ $show->start_date->format('d F Y') }}</p>
        </div>
        @can('run sort')
        <form method="POST" action="{{ route('admin.logistics.run-sort', [$show, $group]) }}">
            @csrf
            <button type="submit"
                    class="bg-amber-500 hover:bg-amber-400 text-gray-950 text-sm font-semibold px-4 py-2 rounded transition">
                {{ $latestSortAt ? 'Re-run Sort' : 'Run Sort' }}
            </button>
        </form>
        @endcan
    </div>

    {{-- Sort Summary --}}
    <div class="bg-white border border-gray-200 rounded-lg p-5">
        <h3 class="text-sm font-semibold text-gray-700 uppercase tracking-wide mb-3">Sort Summary</h3>
        <dl class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-sm">
            <div>
                <dt class="text-gray-500">Sort Status</dt>
                <dd class="font-medium text-gray-900 mt-0.5">
                    @if($latestSortAt)
                    <span class="text-xs bg-green-100 text-green-700 px-2 py-0.5 rounded font-medium">Run {{ $latestSortAt->format('d/m/Y H:i') }}</span>
                    @else
                    <span class="text-xs bg-gray-100 text-gray-500 px-2 py-0.5 rounded font-medium">Not run</span>
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-gray-500">Drivers</dt>
                <dd class="font-semibold text-gray-900 text-lg mt-0.5">{{ $driverSignups->count() }}</dd>
            </div>
            <div>
                <dt class="text-gray-500">Assigned</dt>
                <dd class="font-semibold text-gray-900 text-lg mt-0.5">{{ $totalAssigned }} / {{ $allPassengerSignups->count() }}</dd>
            </div>
            <div>
                <dt class="text-gray-500">Seat Utilisation</dt>
                <dd class="font-semibold text-gray-900 text-lg mt-0.5">{{ $totalAssigned }} / {{ $totalSeats }}</dd>
            </div>
        </dl>
    </div>

    {{-- Flagged Issues --}}
    @if($unassignedPassengers->isNotEmpty())
    <div class="bg-red-50 border border-red-200 rounded-lg p-5">
        <h3 class="text-sm font-semibold text-red-700 uppercase tracking-wide mb-2">Flagged Issues</h3>
        <p class="text-sm text-red-600 mb-2">{{ $unassignedPassengers->count() }} unassigned passenger(s):</p>
        <div class="flex flex-wrap gap-2">
            @foreach($unassignedPassengers as $p)
            <span class="text-xs bg-red-100 text-red-700 border border-red-200 px-2 py-0.5 rounded">
                {{ $p->user?->name ?? 'Unknown' }}
            </span>
            @endforeach
        </div>
    </div>
    @endif

    {{-- Car Assignment Cards --}}
    <div class="space-y-4">
        <h3 class="text-sm font-semibold text-gray-700 uppercase tracking-wide">Car Assignments</h3>

        @forelse($driverSignups as $driverSignup)
        @php
            $usedSeats = $driverSignup->passengerAssignments->count();
            $totalDriverSeats = $driverSignup->user->car_seats ?? 4;
            $fuel = $driverSignup->fuelCalculation;
        @endphp
        <div class="bg-white border border-gray-200 rounded-lg overflow-hidden">
            <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between bg-gray-50">
                <div>
                    <span class="font-semibold text-gray-800">{{ $driverSignup->user->name }}</span>
                    <span class="ml-2 text-xs text-gray-500">{{ $usedSeats }} / {{ $totalDriverSeats }} seats used</span>
                </div>
                @if($fuel)
                <span class="text-xs text-gray-500">
                    {{ $fuel->total_distance_miles }} mi &middot; £{{ number_format($fuel->total_cost_gbp, 2) }}
                </span>
                @endif
            </div>

            @if($driverSignup->passengerAssignments->isNotEmpty())
            <div class="divide-y divide-gray-50">
                @foreach($driverSignup->passengerAssignments as $assignment)
                <div class="px-5 py-3 flex items-center justify-between">
                    <div>
                        <span class="text-sm font-medium text-gray-800">{{ $assignment->passengerSignup?->user?->name ?? 'Unknown' }}</span>
                        @if($assignment->passengerSignup?->pickupLocation)
                        <p class="text-xs text-gray-400 mt-0.5">{{ $assignment->passengerSignup->pickupLocation->label }} — {{ $assignment->passengerSignup->pickupLocation->address }}</p>
                        @else
                        <p class="text-xs text-gray-400 mt-0.5">No pickup location</p>
                        @endif
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-xs px-2 py-0.5 rounded
                            {{ $assignment->pickup_status === 'confirmed' ? 'bg-green-100 text-green-700' : '' }}
                            {{ $assignment->pickup_status === 'pending' ? 'bg-yellow-100 text-yellow-700' : '' }}
                            {{ $assignment->pickup_status === 'declined' ? 'bg-red-100 text-red-700' : '' }}">
                            {{ ucfirst($assignment->pickup_status) }}
                        </span>
                        @canany(['override assignments', 'run sort'])
                        <button type="button"
                                x-on:click="assignModal = true; assignPassengerId = {{ $assignment->passenger_signup_id }}; assignPassengerName = '{{ addslashes($assignment->passengerSignup?->user?->name ?? '') }}'"
                                class="text-xs text-blue-600 hover:text-blue-800 font-medium">
                            Move
                        </button>
                        <form method="POST" action="{{ route('admin.logistics.unassign', [$show, $group]) }}"
                              onsubmit="return confirm('Remove this passenger from the car?')">
                            @csrf
                            <input type="hidden" name="passenger_signup_id" value="{{ $assignment->passenger_signup_id }}">
                            <button type="submit" class="text-xs text-red-500 hover:text-red-700 font-medium">Remove</button>
                        </form>
                        @endcanany
                    </div>
                </div>
                @endforeach
            </div>
            @else
            <p class="px-5 py-3 text-sm text-gray-400">No passengers assigned to this car.</p>
            @endif
        </div>
        @empty
        <div class="bg-white border border-gray-200 rounded-lg p-8 text-center">
            <p class="text-gray-400">No drivers signed up for this group.</p>
        </div>
        @endforelse
    </div>

    {{-- Unassigned Passengers --}}
    @if($unassignedPassengers->isNotEmpty())
    <div class="bg-white border border-gray-200 rounded-lg overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 bg-red-50">
            <h3 class="text-sm font-semibold text-red-700 uppercase tracking-wide">Unassigned Passengers</h3>
        </div>
        <div class="divide-y divide-gray-50">
            @foreach($unassignedPassengers as $passenger)
            <div class="px-5 py-3 flex items-center justify-between">
                <div>
                    <span class="text-sm font-medium text-gray-800">{{ $passenger->user?->name ?? 'Unknown' }}</span>
                    @if($passenger->pickupLocation)
                    <p class="text-xs text-gray-400 mt-0.5">{{ $passenger->pickupLocation->label }}</p>
                    @endif
                </div>
                @canany(['override assignments', 'run sort'])
                <button type="button"
                        x-on:click="assignModal = true; assignPassengerId = {{ $passenger->id }}; assignPassengerName = '{{ addslashes($passenger->user?->name ?? '') }}'"
                        class="text-xs bg-amber-500 hover:bg-amber-400 text-gray-950 font-semibold px-3 py-1.5 rounded transition">
                    Assign to Car
                </button>
                @endcanany
            </div>
            @endforeach
        </div>
    </div>
    @endif

    {{-- Manual Assignment Modal --}}
    @canany(['override assignments', 'run sort'])
    <div x-show="assignModal" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/50"
         x-on:keydown.escape.window="assignModal = false">
        <div class="bg-white rounded-xl shadow-xl w-full max-w-md p-6" x-on:click.stop>
            <h3 class="text-base font-semibold text-gray-800 mb-1">Assign to Car</h3>
            <p class="text-sm text-gray-500 mb-4">Assigning: <span class="font-medium text-gray-800" x-text="assignPassengerName"></span></p>

            <form method="POST" action="{{ route('admin.logistics.assign', [$show, $group]) }}">
                @csrf
                <input type="hidden" name="passenger_signup_id" x-bind:value="assignPassengerId">

                <div class="mb-4">
                    <label class="block text-sm text-gray-700 mb-1">Select Driver</label>
                    <select name="driver_signup_id" required
                            class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-amber-500">
                        <option value="">— Choose a driver —</option>
                        @foreach($driverSignups as $d)
                        @php
                            $usedSeats = $d->passengerAssignments->count();
                            $remaining = ($d->user->car_seats ?? 4) - $usedSeats;
                        @endphp
                        @if($remaining > 0)
                        <option value="{{ $d->id }}">{{ $d->user->name }} ({{ $remaining }} seat(s) free)</option>
                        @endif
                        @endforeach
                    </select>
                    <p class="text-xs text-gray-400 mt-1">Drivers at capacity are not shown. Blocked drivers are excluded server-side.</p>
                </div>

                <div class="flex gap-3">
                    <button type="submit"
                            class="bg-amber-500 hover:bg-amber-400 text-gray-950 text-sm font-semibold px-4 py-2 rounded transition">
                        Assign
                    </button>
                    <button type="button" x-on:click="assignModal = false"
                            class="text-sm text-gray-500 hover:text-gray-700 px-4 py-2">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endcanany

</div>
@endsection
