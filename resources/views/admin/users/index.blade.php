@extends('layouts.admin')
@section('title', 'Users')

@section('content')
<div class="space-y-4">

    <div class="flex items-center justify-between">
        <div class="flex items-center gap-4">
            <h2 class="text-xl font-semibold text-gray-900">Users</h2>
            <a href="{{ request()->fullUrlWithQuery(['archived' => $showArchived ? null : 1]) }}"
               class="text-sm {{ $showArchived ? 'text-indigo-600 font-medium' : 'text-gray-500 hover:text-gray-700' }}">
                {{ $showArchived ? '← Active Users' : 'Show Archived' }}
            </a>
        </div>
        @can('create users')
        <a href="{{ route('admin.users.create') }}" class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded hover:bg-indigo-700 transition">
            + New User
        </a>
        @endcan
    </div>

    {{-- Filters --}}
    <form method="GET" action="{{ route('admin.users.index') }}" class="bg-white rounded-lg border border-gray-200 p-4 flex flex-wrap gap-3 items-end">
        <div>
            <label class="block text-xs text-gray-500 mb-1">Search</label>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Name or email"
                   class="border border-gray-300 rounded px-3 py-1.5 text-sm w-48 focus:outline-none focus:ring-2 focus:ring-indigo-500">
        </div>
        <div>
            <label class="block text-xs text-gray-500 mb-1">Group</label>
            <select name="group" class="border border-gray-300 rounded px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                <option value="">All Groups</option>
                @foreach($groups as $group)
                <option value="{{ $group->id }}" {{ request('group') == $group->id ? 'selected' : '' }}>{{ $group->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs text-gray-500 mb-1">Role</label>
            <select name="role" class="border border-gray-300 rounded px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                <option value="">All Roles</option>
                @foreach($roles as $role)
                <option value="{{ $role->name }}" {{ request('role') === $role->name ? 'selected' : '' }}>{{ $role->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs text-gray-500 mb-1">Status</label>
            <select name="active" class="border border-gray-300 rounded px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                <option value="">Any</option>
                <option value="1" {{ request('active') === '1' ? 'selected' : '' }}>Active</option>
                <option value="0" {{ request('active') === '0' ? 'selected' : '' }}>Inactive</option>
            </select>
        </div>
        <div>
            <label class="block text-xs text-gray-500 mb-1">Driving</label>
            <select name="driving" class="border border-gray-300 rounded px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                <option value="">Any</option>
                <option value="1" {{ request('driving') === '1' ? 'selected' : '' }}>Drivers</option>
                <option value="0" {{ request('driving') === '0' ? 'selected' : '' }}>Passengers</option>
            </select>
        </div>
        <button type="submit" class="px-4 py-1.5 bg-gray-800 text-white text-sm rounded hover:bg-gray-900 transition">Filter</button>
        <a href="{{ route('admin.users.index') }}" class="text-sm text-gray-500 hover:text-gray-700 py-1.5">Reset</a>
    </form>

    <div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-5 py-3 text-left font-medium text-gray-500 uppercase tracking-wide text-xs">Name</th>
                    <th class="px-5 py-3 text-left font-medium text-gray-500 uppercase tracking-wide text-xs">Email</th>
                    <th class="px-5 py-3 text-left font-medium text-gray-500 uppercase tracking-wide text-xs">Group</th>
                    <th class="px-5 py-3 text-left font-medium text-gray-500 uppercase tracking-wide text-xs">Role</th>
                    <th class="px-5 py-3 text-left font-medium text-gray-500 uppercase tracking-wide text-xs">Driver</th>
                    <th class="px-5 py-3 text-left font-medium text-gray-500 uppercase tracking-wide text-xs">Status</th>
                    <th class="px-5 py-3 text-right font-medium text-gray-500 uppercase tracking-wide text-xs">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($users as $user)
                <tr class="hover:bg-gray-50">
                    <td class="px-5 py-3 font-medium text-gray-900">{{ $user->name }}</td>
                    <td class="px-5 py-3 text-gray-600">{{ $user->email }}</td>
                    <td class="px-5 py-3 text-gray-600">{{ $user->group?->name ?? '—' }}</td>
                    <td class="px-5 py-3 text-gray-600">{{ $user->roles->pluck('name')->join(', ') }}</td>
                    <td class="px-5 py-3">
                        @if($user->willing_to_drive)
                        <span class="text-green-600 font-medium">Yes</span>
                        @else
                        <span class="text-gray-400">No</span>
                        @endif
                    </td>
                    <td class="px-5 py-3">
                        @if($user->trashed())
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-red-100 text-red-700">Archived</span>
                        @elseif($user->is_active)
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-green-100 text-green-700">Active</span>
                        @else
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-600">Inactive</span>
                        @endif
                    </td>
                    <td class="px-5 py-3 text-right space-x-3">
                        <a href="{{ route('admin.users.show', $user) }}" class="text-gray-600 hover:underline">View</a>
                        @can('update', $user)
                        <a href="{{ route('admin.users.edit', $user) }}" class="text-indigo-600 hover:underline">Edit</a>
                        @endcan
                        @can('delete', $user)
                        <form method="POST" action="{{ route('admin.users.destroy', $user) }}" class="inline"
                              onsubmit="return confirm('Deactivate {{ $user->name }}?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-red-500 hover:underline">Deactivate</button>
                        </form>
                        @endcan
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="px-5 py-8 text-center text-gray-400">No users found.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
        <div class="px-5 py-4 border-t border-gray-100">
            {{ $users->links() }}
        </div>
    </div>

</div>
@endsection
