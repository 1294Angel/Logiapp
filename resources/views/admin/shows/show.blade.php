@extends('layouts.admin')

@section('title', $show->name)

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex items-start justify-between">
        <div>
            <h2 class="text-lg font-semibold text-gray-800">{{ $show->name }}</h2>
            <p class="text-sm text-gray-500">{{ $show->location_name }}</p>
        </div>
        <div class="flex items-center gap-2">
            @can('edit shows')
            <a href="{{ route('admin.shows.edit', $show) }}"
               class="bg-amber-500 hover:bg-amber-400 text-gray-950 text-sm font-semibold px-4 py-2 rounded transition">
                Edit Show
            </a>
            @endcan
            @can('delete shows')
            <form method="POST" action="{{ route('admin.shows.destroy', $show) }}"
                  onsubmit="return confirm('Archive this show?')">
                @csrf
                @method('DELETE')
                <button type="submit"
                        class="bg-red-50 hover:bg-red-100 text-red-700 text-sm font-medium px-4 py-2 rounded border border-red-200 transition">
                    Archive
                </button>
            </form>
            @endcan
        </div>
    </div>

    {{-- Details card --}}
    <div class="bg-white border border-gray-200 rounded-lg p-6">
        <h3 class="text-sm font-semibold text-gray-700 mb-4 uppercase tracking-wide">Show Details</h3>
        <dl class="grid grid-cols-2 sm:grid-cols-3 gap-4 text-sm">
            <div>
                <dt class="text-gray-500">Location</dt>
                <dd class="font-medium text-gray-900">{{ $show->location_name }}</dd>
                <dd class="text-gray-500">{{ $show->location_address }}</dd>
            </div>
            <div>
                <dt class="text-gray-500">Dates</dt>
                <dd class="font-medium text-gray-900">
                    {{ $show->start_date->format('d/m/Y') }}
                    @if($show->start_date->ne($show->end_date))
                    &ndash; {{ $show->end_date->format('d/m/Y') }}
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-gray-500">Max Attendees</dt>
                <dd class="font-medium text-gray-900">{{ $show->max_attendees ?? 'Unlimited' }}</dd>
            </div>
            <div>
                <dt class="text-gray-500">Public From</dt>
                <dd class="font-medium text-gray-900">{{ $show->public_from->format('d/m/Y H:i') }}</dd>
            </div>
            <div>
                <dt class="text-gray-500">Status</dt>
                <dd>
                    @php $status = $show->statusLabel(); @endphp
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium
                        {{ $status === 'Live' ? 'bg-green-100 text-green-700' : '' }}
                        {{ $status === 'Draft' ? 'bg-blue-100 text-blue-700' : '' }}
                        {{ $status === 'Inactive' ? 'bg-gray-100 text-gray-600' : '' }}
                        {{ $status === 'Archived' ? 'bg-red-100 text-red-600' : '' }}">
                        {{ $status }}
                    </span>
                </dd>
            </div>
            <div>
                <dt class="text-gray-500">Auto-enrol</dt>
                <dd class="font-medium text-gray-900">{{ $show->auto_enrol_groups ? 'Yes' : 'No' }}</dd>
            </div>
        </dl>
    </div>

    {{-- Applicable Groups --}}
    <div class="bg-white border border-gray-200 rounded-lg overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
            <h3 class="text-sm font-semibold text-gray-700 uppercase tracking-wide">Applicable Groups</h3>
            @if($show->auto_enrol_groups)
            <span class="text-xs text-blue-600 bg-blue-50 px-2 py-1 rounded border border-blue-100">
                All applicable groups are automatically enrolled
            </span>
            @endif
        </div>

        @if($show->showGroups->isEmpty())
        <p class="px-6 py-4 text-sm text-gray-400">No groups assigned to this show yet.</p>
        @else
        <table class="min-w-full divide-y divide-gray-100 text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">Group</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">Enrolment</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">Enrolled By</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">Enrolled At</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach($show->showGroups as $sg)
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-3 font-medium text-gray-900">{{ $sg->group->name }}</td>
                    <td class="px-4 py-3">
                        @if($sg->enrolled_at)
                            @if($show->auto_enrol_groups)
                            <span class="text-xs bg-blue-100 text-blue-700 px-2 py-0.5 rounded">Auto-enrolled</span>
                            @else
                            <span class="text-xs bg-green-100 text-green-700 px-2 py-0.5 rounded">Enrolled</span>
                            @endif
                        @else
                        <span class="text-xs bg-gray-100 text-gray-500 px-2 py-0.5 rounded">Not enrolled</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-gray-600">{{ $sg->enrolledBy?->name ?? '—' }}</td>
                    <td class="px-4 py-3 text-gray-600">{{ $sg->enrolled_at?->format('d/m/Y H:i') ?? '—' }}</td>
                    <td class="px-4 py-3 text-right">
                        @if(! $sg->enrolled_at)
                        @php
                            $canEnrol = auth()->user()->can('enrol group in show') &&
                                (! auth()->user()->hasRole('group-admin') || auth()->user()->group_id === $sg->group_id);
                        @endphp
                        @if($canEnrol)
                        <form method="POST" action="{{ route('admin.shows.groups.enrol', [$show, $sg->group]) }}" class="inline">
                            @csrf
                            <button type="submit"
                                    class="text-xs bg-amber-500 hover:bg-amber-400 text-gray-950 font-medium px-3 py-1 rounded transition">
                                Enrol
                            </button>
                        </form>
                        @endif
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @endif
    </div>

    {{-- Signups --}}
    @if(auth()->user()->can('view all signups') || auth()->user()->can('view group signups'))
    <div class="bg-white border border-gray-200 rounded-lg overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
            <h3 class="text-sm font-semibold text-gray-700 uppercase tracking-wide">
                Signups
                @if(auth()->user()->can('view group signups') && ! auth()->user()->can('view all signups'))
                — {{ auth()->user()->group?->name }}
                @endif
            </h3>
            @if($signups->isNotEmpty())
            <span class="text-xs text-gray-500">
                {{ $signups->flatten()->count() }} total
                &middot; {{ $signups->flatten()->where('role','driver')->count() }} driver(s)
                &middot; {{ $signups->flatten()->where('role','passenger')->count() }} passenger(s)
            </span>
            @endif
        </div>

        @if($signups->isEmpty())
        <p class="px-6 py-4 text-sm text-gray-400">No sign-ups yet.</p>
        @else
        @foreach($signups as $groupName => $groupSignups)
        <div>
            @if(auth()->user()->can('view all signups'))
            <div class="px-6 py-2 bg-gray-50 border-b border-gray-100 flex items-center justify-between">
                <span class="text-xs font-semibold text-gray-600 uppercase tracking-wide">{{ $groupName }}</span>
                <span class="text-xs text-gray-400">
                    {{ $signupGroups[$groupName]['total'] }} total
                    &middot; {{ $signupGroups[$groupName]['drivers'] }} driver(s)
                    &middot; {{ $signupGroups[$groupName]['passengers'] }} passenger(s)
                </span>
            </div>
            @endif
            <table class="min-w-full divide-y divide-gray-100 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-2 text-left font-medium text-gray-500 text-xs">Member</th>
                        <th class="px-4 py-2 text-left font-medium text-gray-500 text-xs">Role</th>
                        <th class="px-4 py-2 text-left font-medium text-gray-500 text-xs">Status</th>
                        <th class="px-4 py-2 text-left font-medium text-gray-500 text-xs">Tent Spaces</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach($groupSignups as $signup)
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-2 font-medium text-gray-900">{{ $signup->user->name }}</td>
                        <td class="px-4 py-2">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium
                                {{ $signup->role === 'driver' ? 'bg-blue-100 text-blue-700' : 'bg-gray-100 text-gray-600' }}">
                                {{ ucfirst($signup->role) }}
                            </span>
                        </td>
                        <td class="px-4 py-2">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium
                                {{ $signup->status === 'confirmed' ? 'bg-green-100 text-green-700' : 'bg-yellow-100 text-yellow-700' }}">
                                {{ ucfirst($signup->status) }}
                            </span>
                        </td>
                        <td class="px-4 py-2 text-gray-500 text-xs">
                            @if($signup->tent_spaces_available > 0)
                            Offering {{ $signup->tent_spaces_available }}
                            @endif
                            @if($signup->needs_tent_space)
                            <span class="text-orange-500">Needs 1</span>
                            @endif
                            @if(! $signup->tent_spaces_available && ! $signup->needs_tent_space)
                            —
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endforeach
        @endif
    </div>
    @endif

    {{-- Sort Status --}}
    @can('run sort')
    <div class="bg-white border border-gray-200 rounded-lg overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
            <h3 class="text-sm font-semibold text-gray-700 uppercase tracking-wide">Sort Status</h3>
            <form method="POST" action="{{ route('admin.shows.run-sort', $show) }}">
                @csrf
                <button type="submit"
                        class="bg-amber-500 hover:bg-amber-400 text-gray-950 text-xs font-semibold px-3 py-1.5 rounded transition">
                    Run Sort Now
                </button>
            </form>
        </div>

        @if(empty($sortStatus))
        <p class="px-6 py-4 text-sm text-gray-400">No enrolled groups found.</p>
        @else
        <table class="min-w-full divide-y divide-gray-100 text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">Group</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">Status</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">Assigned</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">Unassigned</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach($sortStatus as $status)
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-3 font-medium text-gray-900">{{ $status['group']->name }}</td>
                    <td class="px-4 py-3">
                        @if($status['ran_at'])
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-green-100 text-green-700">
                            Run at {{ $status['ran_at']->format('d/m/Y H:i') }}
                        </span>
                        @else
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-500">
                            Not run
                        </span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-gray-700">{{ $status['assigned'] }}</td>
                    <td class="px-4 py-3">
                        @if($status['unassigned'] > 0)
                        <span class="text-red-600 font-medium">{{ $status['unassigned'] }}</span>
                        @else
                        <span class="text-gray-400">0</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-right">
                        <form method="POST" action="{{ route('admin.shows.run-sort', $show) }}">
                            @csrf
                            <button type="submit"
                                    class="text-xs text-amber-600 hover:text-amber-800 font-medium transition">
                                Re-run Sort
                            </button>
                        </form>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @endif
    </div>
    @endcan

    {{-- Accommodation --}}
    @if(auth()->user()->can('view logistics') || auth()->user()->can('view all signups'))
    <div class="bg-white border border-gray-200 rounded-lg overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100">
            <h3 class="text-sm font-semibold text-gray-700 uppercase tracking-wide">Accommodation — Tent Spaces</h3>
        </div>

        @if(empty($accommodationByGroup))
        <p class="px-6 py-4 text-sm text-gray-400">No enrolled groups found.</p>
        @else
        @foreach($accommodationByGroup as $acc)
        <div class="px-6 py-4 border-b border-gray-100">
            <div class="flex items-center justify-between mb-3">
                <span class="text-sm font-semibold text-gray-700">{{ $acc['group']->name }}</span>
                <div class="flex items-center gap-4 text-xs text-gray-500">
                    <span>Needing: {{ $acc['need_count'] }}</span>
                    <span>Offered: {{ $acc['offered'] }}</span>
                    <span class="{{ $acc['net'] >= 0 ? 'text-green-600' : 'text-red-600' }} font-medium">
                        Net: {{ $acc['net'] >= 0 ? '+' : '' }}{{ $acc['net'] }}
                    </span>
                </div>
            </div>

            @if($acc['signups']->isNotEmpty())
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="text-left">
                        <th class="pb-1 text-xs text-gray-500 font-medium">Member</th>
                        <th class="pb-1 text-xs text-gray-500 font-medium text-center">Spaces Offered</th>
                        <th class="pb-1 text-xs text-gray-500 font-medium text-center">Needs Space?</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @foreach($acc['signups'] as $s)
                    <tr>
                        <td class="py-1.5 text-gray-800">{{ $s->user->name }}</td>
                        <td class="py-1.5 text-center text-gray-600">{{ $s->tent_spaces_available ?: '—' }}</td>
                        <td class="py-1.5 text-center">
                            @if($s->needs_tent_space)
                            <span class="text-orange-500 font-medium">Yes</span>
                            @else
                            <span class="text-gray-400">No</span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
            @else
            <p class="text-xs text-gray-400">No tent space data for this group.</p>
            @endif
        </div>
        @endforeach
        <div class="px-6 py-3 bg-gray-50">
            <p class="text-xs text-gray-400">Tent space matching is self-organised in v1. Auto-matching will be available in v2.</p>
        </div>
        @endif
    </div>
    @endif

</div>
@endsection
