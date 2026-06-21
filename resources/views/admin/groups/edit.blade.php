@extends('layouts.admin')
@section('title', 'Edit Group: ' . $group->name)

@section('content')
<div class="space-y-4">
    <div class="flex items-center gap-2 text-sm text-gray-500">
        <a href="{{ route('admin.groups.index') }}" class="hover:text-gray-700">Groups</a>
        <span>/</span>
        <span class="text-gray-900">{{ $group->name }}</span>
    </div>

    <div class="bg-white rounded-lg border border-gray-200 p-6 max-w-xl">
        <h2 class="text-lg font-semibold text-gray-900 mb-6">Edit Group: {{ $group->name }}</h2>
        <form method="POST" action="{{ route('admin.groups.update', $group) }}">
            @csrf @method('PUT')
            @include('admin.groups._form')
        </form>
    </div>

    @if($groupAdmins->count())
    <div class="bg-white rounded-lg border border-gray-200 p-6 max-w-xl">
        <h3 class="text-sm font-semibold text-gray-700 mb-3">Group Admins (Reeves)</h3>
        <div class="space-y-2">
            @foreach($groupAdmins as $admin)
            <div class="flex items-center justify-between py-2 border-b border-gray-100 last:border-0">
                <div>
                    <div class="text-sm font-medium text-gray-900">{{ $admin->name }}</div>
                    <div class="text-xs text-gray-500">{{ $admin->email }}</div>
                </div>
                <a href="{{ route('admin.users.edit', $admin) }}" class="text-xs text-indigo-600 hover:underline">Edit user</a>
            </div>
            @endforeach
        </div>
    </div>
    @endif

</div>
@endsection
