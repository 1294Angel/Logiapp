@extends('layouts.admin')
@section('title', 'Create User')

@section('content')
<div class="space-y-4">
    <div class="flex items-center gap-2 text-sm text-gray-500">
        <a href="{{ route('admin.users.index') }}" class="hover:text-gray-700">Users</a>
        <span>/</span>
        <span class="text-gray-900">New User</span>
    </div>

    <div class="bg-white rounded-lg border border-gray-200 p-6 max-w-2xl">
        <h2 class="text-lg font-semibold text-gray-900 mb-6">Create New User</h2>
        <form method="POST" action="{{ route('admin.users.store') }}">
            @csrf
            @php $isCreate = true; $currentRole = old('role', ''); @endphp
            @include('admin.users._form')
        </form>
    </div>
</div>
@endsection
