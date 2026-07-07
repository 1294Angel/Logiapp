@extends('layouts.admin')

@section('title', 'Edit Show')

@section('content')
<div class="max-w-3xl space-y-6">

    <div>
        <h2 class="text-lg font-semibold text-gray-800">Edit Show</h2>
        <p class="text-sm text-gray-500">{{ $show->name }}</p>
    </div>

    <form method="POST" action="{{ route('admin.shows.update', $show) }}" class="space-y-6">
        @csrf
        @method('PUT')

        <div class="bg-white border border-gray-200 rounded-lg p-6 space-y-5">

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Name <span class="text-red-500">*</span></label>
                    <input type="text" name="name" value="{{ old('name', $show->name) }}"
                           class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-amber-500 @error('name') border-red-400 @enderror">
                    @error('name') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Location Name <span class="text-red-500">*</span></label>
                    <input type="text" name="location_name" value="{{ old('location_name', $show->location_name) }}"
                           class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-amber-500 @error('location_name') border-red-400 @enderror">
                    @error('location_name') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Location Address <span class="text-red-500">*</span></label>
                    <input type="text" name="location_address" value="{{ old('location_address', $show->location_address) }}"
                           class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-amber-500 @error('location_address') border-red-400 @enderror">
                    @error('location_address') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Start Date <span class="text-red-500">*</span></label>
                    <input type="date" name="start_date" value="{{ old('start_date', $show->start_date->format('Y-m-d')) }}"
                           class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-amber-500 @error('start_date') border-red-400 @enderror">
                    @error('start_date') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">End Date <span class="text-red-500">*</span></label>
                    <input type="date" name="end_date" value="{{ old('end_date', $show->end_date->format('Y-m-d')) }}"
                           class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-amber-500 @error('end_date') border-red-400 @enderror">
                    @error('end_date') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Max Attendees</label>
                    <input type="number" name="max_attendees" value="{{ old('max_attendees', $show->max_attendees) }}" min="1"
                           class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-amber-500 @error('max_attendees') border-red-400 @enderror">
                    @error('max_attendees') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Public From <span class="text-red-500">*</span></label>
                    <input type="datetime-local" name="public_from"
                           value="{{ old('public_from', $show->public_from->format('Y-m-d\TH:i')) }}"
                           class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-amber-500 @error('public_from') border-red-400 @enderror">
                    @error('public_from') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="flex items-center gap-6">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="hidden" name="auto_enrol_groups" value="0">
                        <input type="checkbox" name="auto_enrol_groups" value="1"
                               @checked(old('auto_enrol_groups', $show->auto_enrol_groups))
                               class="w-4 h-4 rounded border-gray-300 text-amber-500 focus:ring-amber-500">
                        <span class="text-sm font-medium text-gray-700">Auto-enrol Groups</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1"
                               @checked(old('is_active', $show->is_active))
                               class="w-4 h-4 rounded border-gray-300 text-amber-500 focus:ring-amber-500">
                        <span class="text-sm font-medium text-gray-700">Active</span>
                    </label>
                </div>

                <div class="sm:col-span-2 border-t border-gray-100 pt-5">
                    <p class="text-sm font-medium text-gray-700 mb-3">Scheduling</p>
                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Auto-sort <span class="text-red-500">*</span></label>
                            <div class="flex items-center gap-2">
                                <input type="number" name="sort_days_before" value="{{ old('sort_days_before', $show->sort_days_before) }}" min="1" max="365"
                                       class="w-24 border border-gray-300 rounded px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-amber-500 @error('sort_days_before') border-red-400 @enderror">
                                <span class="text-sm text-gray-500">days before show</span>
                            </div>
                            @error('sort_days_before') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Reminder notification</label>
                            <div class="flex items-center gap-2">
                                <input type="number" name="reminder_days_before" value="{{ old('reminder_days_before', $show->reminder_days_before) }}" min="1" max="365"
                                       placeholder="—"
                                       class="w-24 border border-gray-300 rounded px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-amber-500 @error('reminder_days_before') border-red-400 @enderror">
                                <span class="text-sm text-gray-500">days before show (leave blank to disable)</span>
                            </div>
                            @error('reminder_days_before') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>
            </div>

            {{-- Applicable Groups --}}
            @if($groups->isNotEmpty())
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Applicable Groups</label>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                    @foreach($groups as $group)
                    <label class="flex items-center gap-2 p-2.5 border border-gray-200 rounded cursor-pointer hover:bg-gray-50">
                        <input type="checkbox" name="applicable_groups[]" value="{{ $group->id }}"
                               @checked(in_array($group->id, old('applicable_groups', $selectedGroups)))
                               class="rounded border-gray-300 text-amber-500 focus:ring-amber-500">
                        <span class="text-sm text-gray-700">{{ $group->name }}</span>
                    </label>
                    @endforeach
                </div>
                @error('applicable_groups') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
            @endif

        </div>

        <div class="flex items-center gap-3">
            <button type="submit"
                    class="bg-amber-500 hover:bg-amber-400 text-gray-950 text-sm font-semibold px-5 py-2 rounded transition">
                Save Changes
            </button>
            <a href="{{ route('admin.shows.show', $show) }}" class="text-sm text-gray-500 hover:text-gray-800">Cancel</a>
        </div>
    </form>
</div>
@endsection
