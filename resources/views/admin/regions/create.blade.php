@extends('layouts.admin')
@section('title', 'New Region')

@section('content')
<div class="max-w-xl space-y-4">

    <a href="{{ route('admin.regions.index') }}" class="text-sm text-gray-500 hover:text-gray-700">← Back to Regions</a>

    <div class="bg-white border border-gray-200 rounded-lg p-6 space-y-5">
        <h2 class="text-lg font-semibold text-gray-900">Create Region</h2>

        <form method="POST" action="{{ route('admin.regions.store') }}" class="space-y-4">
            @csrf

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Region Name <span class="text-red-500">*</span></label>
                <input type="text" name="name" value="{{ old('name') }}" required
                       class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                @error('name') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                <textarea name="description" rows="2"
                          class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">{{ old('description') }}</textarea>
            </div>

            @if($unassignedGroups->isNotEmpty())
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Assign Groups to this Region</label>
                <div class="border border-gray-200 rounded divide-y divide-gray-100 max-h-60 overflow-y-auto">
                    @foreach($unassignedGroups as $group)
                    <label class="flex items-center gap-3 px-4 py-2.5 hover:bg-gray-50 cursor-pointer text-sm">
                        <input type="checkbox" name="group_ids[]" value="{{ $group->id }}"
                               {{ in_array($group->id, old('group_ids', [])) ? 'checked' : '' }}
                               class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                        <span class="text-gray-800">{{ $group->name }}</span>
                    </label>
                    @endforeach
                </div>
                <p class="text-xs text-gray-400 mt-1">Only unassigned groups are shown. You can reassign groups later.</p>
            </div>
            @endif

            <div class="flex gap-3 pt-2">
                <button type="submit" class="px-5 py-2 bg-gray-900 text-white text-sm rounded hover:bg-gray-700 transition">
                    Create Region
                </button>
                <a href="{{ route('admin.regions.index') }}" class="px-5 py-2 border border-gray-200 text-sm rounded hover:bg-gray-50 transition">
                    Cancel
                </a>
            </div>
        </form>
    </div>

</div>
@endsection
