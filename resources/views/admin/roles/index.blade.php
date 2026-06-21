@extends('layouts.admin')
@section('title', 'Roles & Permissions')

@section('content')
<div class="space-y-4">

    <div class="flex items-center justify-between">
        <h2 class="text-xl font-semibold text-gray-900">Roles & Permissions</h2>
        <a href="{{ route('admin.roles.create') }}" class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded hover:bg-indigo-700 transition">
            + New Role
        </a>
    </div>

    <div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-5 py-3 text-left font-medium text-gray-500 uppercase tracking-wide text-xs">Role</th>
                    <th class="px-5 py-3 text-left font-medium text-gray-500 uppercase tracking-wide text-xs">Permissions</th>
                    <th class="px-5 py-3 text-left font-medium text-gray-500 uppercase tracking-wide text-xs">Users</th>
                    <th class="px-5 py-3 text-right font-medium text-gray-500 uppercase tracking-wide text-xs">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach($roles as $role)
                <tr class="hover:bg-gray-50">
                    <td class="px-5 py-3 font-medium text-gray-900 flex items-center gap-2">
                        {{ $role->name }}
                        @if(in_array($role->name, $defaultRoles))
                        <span title="Default role — cannot be deleted">
                            <svg class="w-4 h-4 text-gray-400" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"/></svg>
                        </span>
                        @endif
                    </td>
                    <td class="px-5 py-3 text-gray-600">{{ $role->permissions_count }}</td>
                    <td class="px-5 py-3 text-gray-600">{{ $role->users_count }}</td>
                    <td class="px-5 py-3 text-right space-x-3">
                        <a href="{{ route('admin.roles.edit', $role) }}" class="text-indigo-600 hover:underline">Edit</a>
                        @if(!in_array($role->name, $defaultRoles))
                        <form method="POST" action="{{ route('admin.roles.destroy', $role) }}" class="inline"
                              onsubmit="return confirm('Delete role {{ $role->name }}? This cannot be undone.')">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-red-500 hover:underline">Delete</button>
                        </form>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

</div>
@endsection
