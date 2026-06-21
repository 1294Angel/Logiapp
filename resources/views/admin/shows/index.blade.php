@extends('layouts.admin')

@section('title', 'Shows')

@section('content')
<div class="space-y-4">

    {{-- Header --}}
    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-lg font-semibold text-gray-800">Shows</h2>
            <p class="text-sm text-gray-500">Manage events and applicable groups</p>
        </div>
        @can('create shows')
        <a href="{{ route('admin.shows.create') }}"
           class="inline-flex items-center gap-2 bg-amber-500 hover:bg-amber-400 text-gray-950 text-sm font-semibold px-4 py-2 rounded transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
            </svg>
            New Show
        </a>
        @endcan
    </div>

    {{-- Filters --}}
    <form method="GET" class="bg-white border border-gray-200 rounded-lg p-4 flex flex-wrap gap-3 items-end">
        <div>
            <label class="block text-xs text-gray-500 mb-1">Status</label>
            <select name="status" class="text-sm border border-gray-300 rounded px-2 py-1.5 focus:outline-none focus:ring-1 focus:ring-amber-500">
                <option value="">All</option>
                <option value="active" @selected(request('status') === 'active')>Active</option>
                <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
            </select>
        </div>
        <div>
            <label class="block text-xs text-gray-500 mb-1">From</label>
            <input type="date" name="from" value="{{ request('from') }}"
                   class="text-sm border border-gray-300 rounded px-2 py-1.5 focus:outline-none focus:ring-1 focus:ring-amber-500">
        </div>
        <div>
            <label class="block text-xs text-gray-500 mb-1">To</label>
            <input type="date" name="to" value="{{ request('to') }}"
                   class="text-sm border border-gray-300 rounded px-2 py-1.5 focus:outline-none focus:ring-1 focus:ring-amber-500">
        </div>
        <div>
            <label class="block text-xs text-gray-500 mb-1">Group</label>
            <select name="group" class="text-sm border border-gray-300 rounded px-2 py-1.5 focus:outline-none focus:ring-1 focus:ring-amber-500">
                <option value="">All Groups</option>
                @foreach($groups as $group)
                <option value="{{ $group->id }}" @selected(request('group') == $group->id)>{{ $group->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex items-center gap-2">
            <label class="flex items-center gap-1.5 text-sm text-gray-600 cursor-pointer">
                <input type="checkbox" name="archived" value="1" @checked(request('archived'))
                       class="rounded border-gray-300 text-amber-500 focus:ring-amber-500">
                Show Archived
            </label>
        </div>
        <button type="submit"
                class="bg-gray-800 hover:bg-gray-700 text-white text-sm px-3 py-1.5 rounded transition">
            Filter
        </button>
        <a href="{{ route('admin.shows.index') }}" class="text-sm text-gray-500 hover:text-gray-800 py-1.5">Clear</a>
    </form>

    {{-- Table --}}
    <div class="bg-white border border-gray-200 rounded-lg overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">Name</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">Location</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">Start</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">End</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">Groups</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">Public From</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">Status</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($shows as $show)
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-3 font-medium text-gray-900">{{ $show->name }}</td>
                    <td class="px-4 py-3 text-gray-600">{{ $show->location_name }}</td>
                    <td class="px-4 py-3 text-gray-600">{{ $show->start_date->format('d/m/Y') }}</td>
                    <td class="px-4 py-3 text-gray-600">{{ $show->end_date->format('d/m/Y') }}</td>
                    <td class="px-4 py-3 text-gray-600">
                        <span class="font-medium">{{ $show->groups_count }}</span>
                        @if($show->groups->isNotEmpty())
                        <span class="text-gray-400 text-xs ml-1">({{ $show->groups->pluck('name')->join(', ') }})</span>
                        @endif
                        @if($show->show_groups_count > 0)
                        <span class="ml-1 text-xs bg-green-100 text-green-700 px-1.5 py-0.5 rounded">{{ $show->show_groups_count }} enrolled</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-gray-600">{{ $show->public_from->format('d/m/Y') }}</td>
                    <td class="px-4 py-3">
                        @php $status = $show->statusLabel(); @endphp
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium
                            {{ $status === 'Live' ? 'bg-green-100 text-green-700' : '' }}
                            {{ $status === 'Draft' ? 'bg-blue-100 text-blue-700' : '' }}
                            {{ $status === 'Inactive' ? 'bg-gray-100 text-gray-600' : '' }}
                            {{ $status === 'Archived' ? 'bg-red-100 text-red-600' : '' }}">
                            {{ $status }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-right">
                        <div class="flex items-center justify-end gap-2">
                            <a href="{{ route('admin.shows.show', $show) }}"
                               class="text-gray-500 hover:text-gray-800 text-xs">View</a>
                            @can('edit shows')
                            <a href="{{ route('admin.shows.edit', $show) }}"
                               class="text-amber-600 hover:text-amber-800 text-xs">Edit</a>
                            @endcan
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="px-4 py-8 text-center text-gray-400">No shows found.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $shows->links() }}
</div>
@endsection
