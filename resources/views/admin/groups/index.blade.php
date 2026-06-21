@extends('layouts.admin')
@section('title', 'Groups')

@section('content')
<div class="space-y-4">

    <div class="flex items-center justify-between">
        <div class="flex items-center gap-4">
            <h2 class="text-xl font-semibold text-gray-900">Groups</h2>
            <a href="{{ request()->fullUrlWithQuery(['archived' => $showArchived ? null : 1]) }}"
               class="text-sm {{ $showArchived ? 'text-indigo-600 font-medium' : 'text-gray-500 hover:text-gray-700' }}">
                {{ $showArchived ? '← Active Groups' : 'Show Archived' }}
            </a>
        </div>
        @can('create groups')
        <a href="{{ route('admin.groups.create') }}" class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded hover:bg-indigo-700 transition">
            + New Group
        </a>
        @endcan
    </div>

    <div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-5 py-3 text-left font-medium text-gray-500 uppercase tracking-wide text-xs">Name</th>
                    <th class="px-5 py-3 text-left font-medium text-gray-500 uppercase tracking-wide text-xs">Slug</th>
                    <th class="px-5 py-3 text-left font-medium text-gray-500 uppercase tracking-wide text-xs">Members</th>
                    <th class="px-5 py-3 text-left font-medium text-gray-500 uppercase tracking-wide text-xs">Group Admins</th>
                    <th class="px-5 py-3 text-left font-medium text-gray-500 uppercase tracking-wide text-xs">Status</th>
                    <th class="px-5 py-3 text-right font-medium text-gray-500 uppercase tracking-wide text-xs">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($groups as $group)
                <tr class="hover:bg-gray-50">
                    <td class="px-5 py-3 font-medium text-gray-900">{{ $group->name }}</td>
                    <td class="px-5 py-3 text-gray-500 font-mono text-xs">{{ $group->slug }}</td>
                    <td class="px-5 py-3 text-gray-600">{{ $group->members_count }}</td>
                    <td class="px-5 py-3 text-gray-600">{{ $group->group_admins_count }}</td>
                    <td class="px-5 py-3">
                        @if($showArchived)
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-red-100 text-red-700">Archived</span>
                        @elseif($group->is_active)
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-green-100 text-green-700">Active</span>
                        @else
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-600">Inactive</span>
                        @endif
                    </td>
                    <td class="px-5 py-3 text-right space-x-3">
                        @if($showArchived)
                        <form method="POST" action="{{ route('admin.groups.restore', $group->id) }}" class="inline">
                            @csrf
                            <button type="submit" class="text-green-600 hover:underline">Restore</button>
                        </form>
                        @else
                        @can('edit groups')
                        <a href="{{ route('admin.groups.edit', $group) }}" class="text-indigo-600 hover:underline">Edit</a>
                        @endcan
                        @can('delete groups')
                        <form method="POST" action="{{ route('admin.groups.destroy', $group) }}" class="inline"
                              onsubmit="return confirm('Archive group {{ $group->name }}?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-red-500 hover:underline">Archive</button>
                        </form>
                        @endcan
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="px-5 py-8 text-center text-gray-400">No groups found.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

</div>
@endsection
