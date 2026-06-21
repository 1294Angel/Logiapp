@extends('layouts.admin')
@section('title', 'Edit User: ' . $user->name)

@section('content')
<div class="space-y-4">
    <div class="flex items-center gap-2 text-sm text-gray-500">
        <a href="{{ route('admin.users.index') }}" class="hover:text-gray-700">Users</a>
        <span>/</span>
        <a href="{{ route('admin.users.show', $user) }}" class="hover:text-gray-700">{{ $user->name }}</a>
        <span>/</span>
        <span class="text-gray-900">Edit</span>
    </div>

    <div class="bg-white rounded-lg border border-gray-200 p-6 max-w-2xl">
        <h2 class="text-lg font-semibold text-gray-900 mb-6">Edit User: {{ $user->name }}</h2>
        <form method="POST" action="{{ route('admin.users.update', $user) }}">
            @csrf @method('PUT')
            @include('admin.users._form')
        </form>
    </div>
</div>
@endsection
