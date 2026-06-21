@extends('layouts.admin')
@section('title', 'Regions')

@section('content')
<div class="space-y-4">

    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-xl font-semibold text-gray-900">Regions</h2>
            <p class="text-sm text-gray-500 mt-0.5">Each region is managed by a Warden. Groups are assigned to regions.</p>
        </div>
        <a href="{{ route('admin.regions.create') }}"
           class="px-4 py-2 bg-gray-900 text-white text-sm rounded hover:bg-gray-700 transition">
            + New Region
        </a>
    </div>

    @if($regions->isEmpty())
    <div class="bg-white border border-gray-200 rounded-lg p-10 text-center text-gray-400">
        No regions yet. Create your first region to start assigning groups.
    </div>
    @else
    <div class="space-y-3">
        @foreach($regions as $region)
        <div class="bg-white border border-gray-200 rounded-lg p-5">
            <div class="flex items-start justify-between gap-4">
                <div class="flex-1">
                    <div class="flex items-center gap-3">
                        <h3 class="font-semibold text-gray-900">{{ $region->name }}</h3>
                        <span class="text-xs text-gray-400 font-mono">{{ $region->slug }}</span>
                    </div>
                    @if($region->description)
                    <p class="text-sm text-gray-500 mt-1">{{ $region->description }}</p>
                    @endif

                    <div class="mt-3 flex flex-wrap gap-4 text-sm">
                        <div>
                            <span class="text-gray-500">Warden:</span>
                            @if($region->warden)
                            <span class="font-medium text-gray-800">{{ $region->warden->name }}</span>
                            <span class="text-xs text-gray-400 ml-1">({{ $region->warden->username }})</span>
                            @else
                            <span class="text-amber-600 font-medium">Not assigned</span>
                            @endif
                        </div>
                        <div>
                            <span class="text-gray-500">Groups:</span>
                            <span class="font-medium text-gray-800">{{ $region->groups->count() }}</span>
                        </div>
                    </div>

                    @if($region->groups->isNotEmpty())
                    <div class="mt-2 flex flex-wrap gap-1.5">
                        @foreach($region->groups->sortBy('name') as $group)
                        <span class="inline-block bg-gray-100 text-gray-600 text-xs px-2 py-0.5 rounded">{{ $group->name }}</span>
                        @endforeach
                    </div>
                    @endif
                </div>

                <div class="flex gap-2 flex-shrink-0">
                    <a href="{{ route('admin.regions.edit', $region) }}"
                       class="text-sm px-3 py-1.5 border border-gray-200 rounded hover:bg-gray-50 transition">
                        Edit
                    </a>
                    <form method="POST" action="{{ route('admin.regions.destroy', $region) }}"
                          onsubmit="return confirm('Delete region {{ addslashes($region->name) }}? Groups will be unlinked.')">
                        @csrf @method('DELETE')
                        <button class="text-sm px-3 py-1.5 border border-red-200 text-red-600 rounded hover:bg-red-50 transition">
                            Delete
                        </button>
                    </form>
                </div>
            </div>
        </div>
        @endforeach
    </div>
    @endif

</div>
@endsection
