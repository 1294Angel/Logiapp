@extends('layouts.admin')
@section('title', 'Edit Region')

@section('content')
<div class="max-w-xl space-y-4">

    <a href="{{ route('admin.regions.index') }}" class="text-sm text-gray-500 hover:text-gray-700">← Back to Regions</a>

    <div class="bg-white border border-gray-200 rounded-lg p-6 space-y-5">
        <h2 class="text-lg font-semibold text-gray-900">Edit Region — {{ $region->name }}</h2>

        <form method="POST" action="{{ route('admin.regions.update', $region) }}" class="space-y-4">
            @csrf @method('PUT')

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Region Name <span class="text-red-500">*</span></label>
                <input type="text" name="name" value="{{ old('name', $region->name) }}" required
                       class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                @error('name') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                <textarea name="description" rows="2"
                          class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">{{ old('description', $region->description) }}</textarea>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Groups in this Region</label>
                <div class="border border-gray-200 rounded divide-y divide-gray-100 max-h-72 overflow-y-auto">
                    {{-- Currently assigned groups --}}
                    @foreach($region->groups->sortBy('name') as $group)
                    <label class="flex items-center gap-3 px-4 py-2.5 hover:bg-gray-50 cursor-pointer text-sm">
                        <input type="checkbox" name="group_ids[]" value="{{ $group->id }}" checked
                               class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                        <span class="text-gray-800">{{ $group->name }}</span>
                        <span class="text-xs text-green-600 ml-auto">current</span>
                    </label>
                    @endforeach

                    {{-- Unassigned groups that can be added --}}
                    @foreach($unassignedGroups->sortBy('name') as $group)
                    <label class="flex items-center gap-3 px-4 py-2.5 hover:bg-gray-50 cursor-pointer text-sm">
                        <input type="checkbox" name="group_ids[]" value="{{ $group->id }}"
                               {{ in_array($group->id, old('group_ids', [])) ? 'checked' : '' }}
                               class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                        <span class="text-gray-800">{{ $group->name }}</span>
                        <span class="text-xs text-gray-400 ml-auto">unassigned</span>
                    </label>
                    @endforeach

                    @if($region->groups->isEmpty() && $unassignedGroups->isEmpty())
                    <div class="px-4 py-3 text-sm text-gray-400">No groups available.</div>
                    @endif
                </div>
                <p class="text-xs text-gray-400 mt-1">Unchecking a current group will remove it from this region (it won't be deleted).</p>
            </div>

            {{-- Warden display (assigned via Provisioning) --}}
            <div class="pt-2 border-t border-gray-100">
                <div class="text-sm font-medium text-gray-700 mb-1">Warden Account</div>
                @if($region->warden)
                <div class="flex items-center gap-3 text-sm">
                    <span class="text-gray-800 font-medium">{{ $region->warden->name }}</span>
                    <span class="text-gray-400 font-mono text-xs">{{ $region->warden->username }}</span>
                    <a href="{{ route('admin.users.edit', $region->warden) }}" class="text-indigo-600 hover:underline text-xs">Edit user →</a>
                </div>
                @else
                <p class="text-sm text-amber-600">No warden assigned. Use <a href="{{ route('admin.provisioning.index') }}" class="underline">Account Provisioning</a> to generate one.</p>
                @endif
            </div>

            <div class="flex gap-3 pt-2">
                <button type="submit" class="px-5 py-2 bg-gray-900 text-white text-sm rounded hover:bg-gray-700 transition">
                    Save Changes
                </button>
                <a href="{{ route('admin.regions.index') }}" class="px-5 py-2 border border-gray-200 text-sm rounded hover:bg-gray-50 transition">
                    Cancel
                </a>
            </div>
        </form>
    </div>

</div>
@endsection
