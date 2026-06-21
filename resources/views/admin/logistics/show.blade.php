@extends('layouts.admin')

@section('title', 'Logistics — ' . $show->name)

@section('content')
<div class="space-y-6">

    <div class="flex items-start justify-between">
        <div>
            <a href="{{ route('admin.logistics.index') }}" class="text-sm text-gray-400 hover:text-gray-600 transition mb-2 block">&larr; All Shows</a>
            <h2 class="text-lg font-semibold text-gray-800">{{ $show->name }}</h2>
            <p class="text-sm text-gray-500">{{ $show->start_date->format('d F Y') }} &middot; {{ $show->location_name }}</p>
        </div>
        @can('run sort')
        <form method="POST" action="{{ route('admin.shows.run-sort', $show) }}">
            @csrf
            <button type="submit"
                    class="bg-amber-500 hover:bg-amber-400 text-gray-950 text-sm font-semibold px-4 py-2 rounded transition">
                Run Sort for All Groups
            </button>
        </form>
        @endcan
    </div>

    @if($groupStats->isEmpty())
    <div class="bg-white border border-gray-200 rounded-lg p-8 text-center">
        <p class="text-gray-400">No enrolled groups for this show.</p>
    </div>
    @else
    <div class="space-y-4">
        @foreach($groupStats as $stat)
        <div class="bg-white border {{ $stat['has_issues'] ? 'border-red-200' : 'border-gray-200' }} rounded-lg p-5">
            <div class="flex items-start justify-between">
                <div>
                    <h3 class="font-semibold text-gray-800">{{ $stat['group']->name }}</h3>
                    <div class="flex items-center gap-4 mt-1 text-xs text-gray-500">
                        <span>{{ $stat['driver_count'] }} driver(s)</span>
                        <span>{{ $stat['passenger_count'] }} passenger(s)</span>
                        <span>{{ $stat['assigned'] }} assigned</span>
                        @if($stat['unassigned']->isNotEmpty())
                        <span class="text-red-600 font-medium">{{ $stat['unassigned']->count() }} unassigned</span>
                        @endif
                    </div>
                    @if($stat['sort_ran_at'])
                    <p class="text-xs text-gray-400 mt-1">Sort run at {{ $stat['sort_ran_at']->format('d/m/Y H:i') }}</p>
                    @else
                    <p class="text-xs text-gray-400 mt-1">Sort not yet run</p>
                    @endif
                </div>
                <div class="flex items-center gap-2">
                    @can('run sort')
                    <form method="POST" action="{{ route('admin.logistics.run-sort', [$show, $stat['group']]) }}">
                        @csrf
                        <button type="submit" class="text-xs text-amber-600 hover:text-amber-800 font-medium border border-amber-200 px-2 py-1 rounded transition">
                            Run Sort
                        </button>
                    </form>
                    @endcan
                    <a href="{{ route('admin.logistics.group-detail', [$show, $stat['group']]) }}"
                       class="text-xs bg-gray-800 text-white hover:bg-gray-700 font-medium px-3 py-1.5 rounded transition">
                        View Detail →
                    </a>
                </div>
            </div>

            @if($stat['unassigned']->isNotEmpty())
            <div class="mt-3 pt-3 border-t border-red-100">
                <p class="text-xs font-medium text-red-600 mb-1">Unassigned passengers:</p>
                <div class="flex flex-wrap gap-2">
                    @foreach($stat['unassigned'] as $p)
                    <span class="text-xs bg-red-50 text-red-700 border border-red-200 px-2 py-0.5 rounded">
                        {{ $p->user?->name ?? 'Unknown' }}
                    </span>
                    @endforeach
                </div>
            </div>
            @endif
        </div>
        @endforeach
    </div>
    @endif

</div>
@endsection
